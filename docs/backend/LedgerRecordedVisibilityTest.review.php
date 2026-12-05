<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\LedgerJournal;
use DateTimeImmutable;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Review only: HC02-P3-A. No ambient RefreshDatabase transaction. */
final class LedgerRecordedVisibilityTest extends TestCase
{
    private const OBSERVER = 'p3_recorded_observer';

    /** Independent SQL visibility witness, not an authorized application read. */
    private function observe(Connection $observer, int $pid, int $owner, string $asset): array
    {
        self::assertSame(0, $observer->transactionLevel());
        $observer->beginTransaction();
        try {
            $observer->statement('SET TRANSACTION ISOLATION LEVEL READ COMMITTED READ ONLY');
            self::assertSame($pid, (int) $observer->selectOne('SELECT pg_backend_pid() AS pid')->pid);
            self::assertSame('read committed', $observer->selectOne("SELECT current_setting('transaction_isolation') AS mode")->mode);
            self::assertSame('on', $observer->selectOne("SELECT current_setting('transaction_read_only') AS mode")->mode);
            return $observer->table('ledger_entries')->where('user_id', $owner)->where('asset_id', $asset)
                ->orderBy('posting_id')->get(['posting_id', 'delta_minor', 'recorded_at'])->map(
                    static fn ($row) => [$row->posting_id, (string) $row->delta_minor, (string) $row->recorded_at]
                )->all();
        } finally {
            $observer->rollBack(0);
        }
    }

    public function test_recorded_ledger_cutoff_is_not_prior_commit_visibility(): void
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
        self::assertNull(config('database.connections.'.self::OBSERVER));
        $schema = 'p3_recorded_visibility_'.bin2hex(random_bytes(12));
        $pids = [];
        DB::statement('CREATE SCHEMA "'.$schema.'"');
        try {
            DB::purge('pgsql');
            config(['database.connections.pgsql.search_path' => $schema]);
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
            $writer = DB::connection('pgsql');
            self::assertSame($schema, $writer->selectOne('SELECT current_schema() AS name')->name);
            config(['database.connections.'.self::OBSERVER => config('database.connections.pgsql')]);
            $observer = DB::connection(self::OBSERVER);
            foreach ([$writer, $observer] as $connection) {
                $connection->statement("SET lock_timeout = '5s'");
                $connection->statement("SET statement_timeout = '10s'");
                $pids[] = (int) $connection->selectOne('SELECT pg_backend_pid() AS pid')->pid;
                self::assertSame($schema, $connection->selectOne('SELECT current_schema() AS name')->name);
            }
            self::assertNotSame($pids[0], $pids[1]);
            self::assertNotSame($writer->getPdo(), $observer->getPdo());
            $owner = User::factory()->create();
            $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic visibility account', 'type' => 'LIQUIDITY']);
            $journal = app(LedgerJournal::class);
            $command = static fn (string $key, LedgerOperation $kind, int $minor, string $date) =>
                new ManualLedgerCommand($key, $kind, $asset->id, new MinorAmount($minor, 'EUR', 2), $date);
            $opening = $journal->post($owner, $command('visibility-open', LedgerOperation::Opening, 71, '2024-01-01'));
            $baseline = $this->observe($observer, $pids[1], (int) $owner->id, $asset->id);
            self::assertCount(1, $baseline);
            self::assertSame([$opening->postingId, '71'], array_slice($baseline[0], 0, 2));

            $writer->beginTransaction();
            $posted = $journal->post($owner, $command('visibility-commit', LedgerOperation::Deposit, 23, '2024-01-02'));
            self::assertSame(1, $writer->transactionLevel());
            self::assertTrue($writer->getPdo()->inTransaction());
            self::assertSame($pids[0], (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid);
            $stored = $writer->table('ledger_postings')->where('id', $posted->postingId)->value('recorded_at');
            self::assertIsString($stored);
            $cutoff = new DateTimeImmutable($stored);
            self::assertSame($baseline, $this->observe($observer, $pids[1], (int) $owner->id, $asset->id));
            self::assertSame(1, $writer->transactionLevel());
            $writer->commit();
            self::assertFalse($writer->getPdo()->inTransaction());
            $committed = $this->observe($observer, $pids[1], (int) $owner->id, $asset->id);
            $expected = [...$baseline, [$posted->postingId, '23', $stored]];
            usort($expected, static fn ($a, $b) => strcmp($a[0], $b[0]));
            self::assertSame($expected, $committed);
            // Actual owned ledger read only AFTER writer releases the owner lock.
            self::assertSame(94, $journal->balance($owner, $asset->id, '2024-01-02', $cutoff)?->minor);
            self::assertSame(71, $journal->balance($owner, $asset->id, '2024-01-01', $cutoff)?->minor);

            $writer->beginTransaction();
            $rolled = $journal->post($owner, $command('visibility-rollback', LedgerOperation::Deposit, 11, '2024-01-03'));
            self::assertSame(1, $writer->transactionLevel());
            $rolledAt = $writer->table('ledger_postings')->where('id', $rolled->postingId)->value('recorded_at');
            self::assertIsString($rolledAt);
            $rollbackCutoff = new DateTimeImmutable($rolledAt);
            self::assertSame($committed, $this->observe($observer, $pids[1], (int) $owner->id, $asset->id));
            $writer->rollBack(0);
            self::assertFalse($writer->getPdo()->inTransaction());
            self::assertSame($committed, $this->observe($observer, $pids[1], (int) $owner->id, $asset->id));
            self::assertSame(94, $journal->balance($owner, $asset->id, '2024-01-03', $rollbackCutoff)?->minor);
            self::assertSame(2, $observer->table('ledger_postings')->count());
            self::assertSame(0, $observer->table('ledger_posting_sources')->count());
            self::assertSame(0, $observer->table('transactions')->count());
        } finally {
            try {
                foreach ([self::OBSERVER, 'pgsql'] as $name) {
                    if (($name === 'pgsql' || isset($observer)) && DB::connection($name)->transactionLevel() > 0) {
                        DB::connection($name)->rollBack(0);
                    }
                }
            } finally {
                DB::purge(self::OBSERVER);
                DB::purge('pgsql');
                config(['database.connections.pgsql' => $original, 'database.connections.'.self::OBSERVER => null]);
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
