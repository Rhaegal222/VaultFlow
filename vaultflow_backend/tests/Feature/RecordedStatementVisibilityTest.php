<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Reconciliation\DateRange;
use App\Models\Asset;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\RecordedStatementIntervals;
use App\Services\Reconciliation\StatementImportApplication;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Actual independent PostgreSQL sessions; no RefreshDatabase ambient transaction. */
final class RecordedStatementVisibilityTest extends TestCase
{
    private const OBSERVER = 'p2_recorded_observer';

    private function reviewedDocument(User $owner, string $start, string $end, string $date, string $label): string
    {
        $text = "BancoPosta\nEstratto conto\nPeriodo: $start - $end\nValuta: EUR\nSaldo iniziale: 6,30\nSaldo finale: 5,00\nTotale entrate: 0,00\nTotale uscite: 1,30\n$date|$date|$label|1,30|";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('synthetic-visibility.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        return $doc->id;
    }

    private function observe(User $owner, string $assetId, DateRange $range, string $cutoff, int $pid): array
    {
        $observer = DB::connection(self::OBSERVER);
        self::assertSame('pgsql', DB::getDefaultConnection());
        self::assertSame(0, $observer->transactionLevel());
        self::assertFalse($observer->getPdo()->inTransaction());
        DB::setDefaultConnection(self::OBSERVER);
        try {
            $observer->beginTransaction();
            $observer->statement('SET TRANSACTION ISOLATION LEVEL READ COMMITTED READ ONLY');
            self::assertSame($pid, (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid);
            self::assertSame('read committed', DB::selectOne("SELECT current_setting('transaction_isolation') AS mode")->mode);
            self::assertSame('on', DB::selectOne("SELECT current_setting('transaction_read_only') AS mode")->mode);
            $result = (new RecordedStatementIntervals())->forAccount($owner, $assetId, $range, $cutoff);
            self::assertSame($pid, (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid);
            foreach (['source_validity_as_of', 'source_coverage_as_of', 'resolved_coverage_as_of', 'posted_coverage_as_of'] as $axis) {
                self::assertNull($result[$axis]);
            }
            return $result;
        } finally {
            try {
                if ($observer->transactionLevel() > 0) {
                    $observer->rollBack(0);
                }
            } finally {
                DB::setDefaultConnection('pgsql');
            }
        }
    }

    public function test_same_recorded_cutoff_does_not_attest_delayed_commit_or_rollback_visibility(): void
    {
        self::assertSame('testing', app()->environment());
        self::assertSame('pgsql', DB::getDefaultConnection());
        self::assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        self::assertEmpty(config('database.connections.pgsql.url'));
        self::assertSame('public', config('database.connections.pgsql.search_path'));
        self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        self::assertSame('public', DB::selectOne('SELECT current_schema() AS name')->name);
        self::assertSame(0, DB::transactionLevel());
        self::assertFalse(DB::connection()->getPdo()->inTransaction());
        $original = config('database.connections.pgsql');
        $originalObserver = config('database.connections.'.self::OBSERVER);
        self::assertNull($originalObserver);

        $schema = 'p2_recorded_visibility_'.bin2hex(random_bytes(12));
        $pids = [];
        DB::statement('CREATE SCHEMA "'.$schema.'"');
        try {
            DB::purge('pgsql');
            config(['database.connections.pgsql.search_path' => $schema]);
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            self::assertSame([], DB::select('SELECT tablename FROM pg_tables WHERE schemaname = ?', [$schema]));
            $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            $writer = DB::connection('pgsql');
            $writer->statement("SET lock_timeout = '5s'");
            $writer->statement("SET statement_timeout = '10s'");
            $pids[] = $writerPid = (int) $writer->selectOne('SELECT pg_backend_pid() AS pid')->pid;
            config(['database.connections.'.self::OBSERVER => config('database.connections.pgsql')]);
            $observer = DB::connection(self::OBSERVER);
            $observer->statement("SET lock_timeout = '5s'");
            $observer->statement("SET statement_timeout = '10s'");
            $pids[] = $observerPid = (int) $observer->selectOne('SELECT pg_backend_pid() AS pid')->pid;
            self::assertNotSame($writerPid, $observerPid);
            self::assertNotSame($writer->getPdo(), $observer->getPdo());
            self::assertSame($schema, $observer->selectOne('SELECT current_schema() AS name')->name);

            $owner = User::factory()->create();
            $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic visibility account', 'type' => 'LIQUIDITY']);
            $firstDoc = $this->reviewedDocument($owner, '01/04/2046', '15/04/2046', '03/04/2046', 'Synthetic commit');
            $secondDoc = $this->reviewedDocument($owner, '16/04/2046', '30/04/2046', '19/04/2046', 'Synthetic rollback');
            $range = new DateRange('2046-04-01', '2046-04-30');
            $cutoff = '2047-05-01T10:00:00Z';
            $this->travelTo(CarbonImmutable::parse($cutoff));
            $service = new RecordedStatementIntervals();
            $producer = app(StatementImportApplication::class);

            $empty = $this->observe($owner, $asset->id, $range, $cutoff, $observerPid);
            self::assertSame([], $empty['recorded_import_ids']);
            self::assertSame('unobserved', $empty['recorded_interval_union']['status']);

            $writer->beginTransaction();
            $first = $producer->import($owner, $firstDoc, 1, $asset->id);
            self::assertSame(1, $writer->transactionLevel());
            self::assertTrue($writer->getPdo()->inTransaction());
            self::assertSame($writerPid, (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid);
            self::assertSame(1, DB::table('statement_imports')->where('id', $first->id)->whereRaw('known_at = ?::timestamptz', [$cutoff])->count());
            self::assertSame([$first->id], $service->forAccount($owner, $asset->id, $range, $cutoff)['recorded_import_ids']);
            // The producer has returned its nested receipt, but the outer
            // transaction is still held; the other backend cannot see it.
            self::assertEquals($empty, $this->observe($owner, $asset->id, $range, $cutoff, $observerPid));
            self::assertSame(1, $writer->transactionLevel());
            $writer->commit();
            self::assertFalse($writer->getPdo()->inTransaction());
            $committed = $this->observe($owner, $asset->id, $range, $cutoff, $observerPid);
            self::assertSame([$first->id], $committed['recorded_import_ids']);
            self::assertSame('partial', $committed['recorded_interval_union']['status']);
            self::assertEquals([new DateRange('2046-04-16', '2046-04-30')], $committed['recorded_interval_union']['missing']);
            $earlier = $this->observe($owner, $asset->id, $range, '2047-05-01T09:59:59Z', $observerPid);
            self::assertSame([], $earlier['recorded_import_ids']);
            self::assertSame('unobserved', $earlier['recorded_interval_union']['status']);

            $writer->beginTransaction();
            $second = $producer->import($owner, $secondDoc, 1, $asset->id);
            self::assertSame(1, $writer->transactionLevel());
            self::assertSame(1, DB::table('statement_imports')->where('id', $second->id)->whereRaw('known_at = ?::timestamptz', [$cutoff])->count());
            $inside = $service->forAccount($owner, $asset->id, $range, $cutoff);
            $expected = [$first->id, $second->id];
            sort($expected, SORT_STRING);
            self::assertSame($expected, $inside['recorded_import_ids']);
            self::assertSame('complete', $inside['recorded_interval_union']['status']);
            self::assertEquals($committed, $this->observe($owner, $asset->id, $range, $cutoff, $observerPid));
            $writer->rollBack();
            self::assertSame(0, $writer->transactionLevel());
            self::assertFalse($writer->getPdo()->inTransaction());
            self::assertEquals($committed, $this->observe($owner, $asset->id, $range, $cutoff, $observerPid));
            self::assertSame(1, $observer->table('statement_imports')->count());
            self::assertSame(1, $observer->table('statement_import_rows')->count());
            self::assertSame(1, $observer->table('statement_balance_observations')->count());
            self::assertSame(0, $observer->table('transactions')->count());
            self::assertSame(0, $observer->table('ledger_postings')->count());
        } finally {
            $this->travelBack();
            DB::setDefaultConnection('pgsql');
            try {
                foreach ([self::OBSERVER, 'pgsql'] as $name) {
                    // No worker processes exist. Roll back/disconnect both
                    // sessions before attempting to remove their schema.
                    if (($name === 'pgsql' || isset($observer)) && DB::connection($name)->transactionLevel() > 0) {
                        DB::connection($name)->rollBack(0);
                    }
                }
            } finally {
                DB::purge(self::OBSERVER);
                DB::purge('pgsql');
                config(['database.connections.pgsql' => $original, 'database.connections.'.self::OBSERVER => $originalObserver]);
            }
            self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
            self::assertSame('public', DB::selectOne('SELECT current_schema() AS name')->name);
            foreach ($pids as $pid) {
                self::assertSame(0, (int) DB::selectOne('SELECT count(*) AS n FROM pg_stat_activity WHERE pid = ?', [$pid])->n,
                    'Synthetic backend still present; schema retained.');
            }
            DB::statement("SET lock_timeout = '5s'");
            DB::statement("SET statement_timeout = '10s'");
            try {
                DB::statement('DROP SCHEMA "'.$schema.'" CASCADE');
            } finally {
                DB::statement('RESET lock_timeout');
                DB::statement('RESET statement_timeout');
            }
        }
    }
}
