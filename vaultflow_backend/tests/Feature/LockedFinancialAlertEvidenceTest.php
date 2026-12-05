<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\Reconciliation\FinancialPostingPort;
use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\AccountingPeriodVerificationService;
use App\Services\Accounting\EconomicClassificationRegistry;
use App\Services\Accounting\FinancialAlertEvidence;
use App\Services\Accounting\LedgerJournal;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\StatementImportApplication;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use LogicException;
use RuntimeException;
use Tests\TestCase;
use Tests\Support\SyntheticPostgresDatabase;

/** Real independent PostgreSQL connection, disposable synthetic schema only. */
final class LockedFinancialAlertEvidenceTest extends TestCase
{
    private function inSyntheticSchema(\Closure $scenario): void
    {
        SyntheticPostgresDatabase::run(fn () => $this->inSyntheticDatabaseSchema($scenario));
    }

    private function inSyntheticDatabaseSchema(\Closure $scenario): void
    {
        self::assertSame('testing', app()->environment());
        self::assertSame('pgsql', config('database.default'));
        self::assertSame(SyntheticPostgresDatabase::current(), config('database.connections.pgsql.database'));
        self::assertEmpty(config('database.connections.pgsql.url'));
        self::assertSame(SyntheticPostgresDatabase::current(), DB::selectOne('SELECT current_database() AS name')->name);
        self::assertSame(0, DB::transactionLevel());
        $original = config('database.connections.pgsql.search_path');
        self::assertSame('public', $original);
        $schema = 'p3_alert_lock_'.bin2hex(random_bytes(12));
        self::assertMatchesRegularExpression('/^p3_alert_lock_[0-9a-f]{24}$/D', $schema);

        // A newly created schema only; no IF NOT EXISTS/adoption and no
        // migrate:fresh, rollback, trigger bypass or truncation of public data.
        DB::statement('CREATE SCHEMA "'.$schema.'"');
        try {
            config(['database.connections.pgsql.search_path' => $schema]);
            DB::purge('pgsql');
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            self::assertSame([], DB::select('SELECT tablename FROM pg_tables WHERE schemaname = ?', [$schema]));
            $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            self::assertSame(0, DB::transactionLevel());
            $scenario($schema);
        } finally {
            // The immutable history exists only inside this test's newly
            // created schema. Workers have already terminated. Never touch
            // public, an existing schema or a production database.
            DB::purge('pgsql');
            config(['database.connections.pgsql.search_path' => $original]);
            self::assertSame(SyntheticPostgresDatabase::current(), DB::selectOne('SELECT current_database() AS name')->name);
            self::assertSame('public', DB::selectOne('SELECT current_schema() AS name')->name);
            DB::statement('DROP SCHEMA "'.$schema.'" CASCADE');
        }
    }

    private function fixture(bool $classify = true): array
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic actuals account', 'type' => 'LIQUIDITY']);
        $text = "Trade Republic\nStatement\nPeriod: 2024-02-01 - 2024-02-29\nCurrency: EUR\nOpening balance: 6.43\nClosing balance: 5.26\nTotal credits: 0.00\nTotal debits: 1.17\n2024-02-11|card_payment|Synthetic actuals debit|-1.17|5.26||";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('actuals.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $import = app(StatementImportApplication::class)->import($owner, $doc->id, 1, $asset->id);
        $row = DB::table('statement_import_rows')->where('statement_import_id', $import->id)->value('id');
        $journal = app(LedgerJournal::class);
        $journal->post($owner, new ManualLedgerCommand('open', LedgerOperation::Opening, $asset->id, new MinorAmount(643, 'EUR', 2), '2024-02-01'));
        $posting = app(FinancialPostingPort::class)->post($journal->prepareStatementMovement($owner, $row, 'payment'));
        if ($classify) {
            app(EconomicClassificationRegistry::class)->manual($owner, $posting->postingId, 0, 'expense', 'expense', 'Synthetic decision');
        }

        return [$owner, $asset, $doc->id];
    }

    public function test_canonical_evidence_locks_survive_until_consumer_finishes(): void
    {
        $this->inSyntheticSchema(function (string $schema): void {
            [$owner, $asset, $doc] = $this->fixture();
            $producer = app(FinancialAlertEvidence::class);
            app(AccountingPeriodVerificationService::class)->closeVerifiedMonth($owner, $asset->id, '2024-02', 'verify', 'Synthetic verification');
            config(['database.connections.p3_alert_peer' => config('database.connections.pgsql')]);
            $peer = DB::connection('p3_alert_peer');
            try {
                self::assertSame($schema, $peer->selectOne('SELECT current_schema() AS name')->name);
                self::assertNotSame((int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid,
                    (int) $peer->selectOne('SELECT pg_backend_pid() AS pid')->pid);
                $calls = 0;
                $rows = ['financial_documents' => $doc, 'users' => $owner->id, 'assets' => $asset->id];
                $result = $producer->withCurrentMonthlyActual($owner, [$asset->id], '2024-02', 'EUR', 2, 'income_minor',
                    function (array $evidence) use ($peer, $rows, &$calls): array {
                        $calls++;
                        self::assertSame(1, DB::transactionLevel());
                        self::assertSame('known', $evidence['status']);
                        self::assertSame('0', $evidence['value_minor']);
                        self::assertFalse($evidence['notification_authority']);
                        foreach ($rows as $table => $id) {
                            try {
                                $peer->transaction(fn () => $peer->table($table)->where('id', $id)->lock('FOR UPDATE NOWAIT')->first());
                                self::fail('Canonical lock was released before the consumer completed.');
                            } catch (QueryException $error) {
                                self::assertSame('55P03', (string) $error->getCode());
                            }
                        }
                        return ['status' => $evidence['status']];
                    });
                self::assertSame(['status' => 'known'], $result);
                self::assertSame(1, $calls);
                self::assertSame(0, DB::transactionLevel());
                foreach ($rows as $table => $id) {
                    self::assertNotNull($peer->transaction(fn () => $peer->table($table)->where('id', $id)->lock('FOR UPDATE NOWAIT')->first()));
                }
                $this->assertDatabaseCount('ledger_postings', 2);
                $this->assertDatabaseCount('ledger_period_verifications', 1);
                $this->assertDatabaseCount('transactions', 0);
            } finally {
                DB::purge('p3_alert_peer');
                config(['database.connections.p3_alert_peer' => null]);
            }
        });
    }

    public function test_consumer_failure_rolls_back_once_and_unknown_stays_null(): void
    {
        $this->inSyntheticSchema(function (string $schema): void {
            [$owner, $asset] = $this->fixture();
            $producer = app(FinancialAlertEvidence::class);
            $calls = 0;
            DB::statement('CREATE TEMP TABLE p3_alert_probe (marker integer NOT NULL) ON COMMIT PRESERVE ROWS');
            try {
                $producer->withCurrentMonthlyActual($owner, [$asset->id], '2024-02', 'EUR', 2, 'income_minor',
                    function (array $evidence) use (&$calls): array {
                        $calls++;
                        self::assertSame('unknown', $evidence['status']);
                        self::assertNull($evidence['value_minor']);
                        DB::table('p3_alert_probe')->insert(['marker' => 1]);
                        throw new RuntimeException('Synthetic consumer failure.');
                    });
                self::fail('Consumer failure was swallowed.');
            } catch (RuntimeException $error) {
                self::assertSame('Synthetic consumer failure.', $error->getMessage());
            }
            self::assertSame(1, $calls);
            self::assertSame(0, DB::transactionLevel());
            self::assertSame(0, DB::table('p3_alert_probe')->count());
            DB::transaction(function () use ($producer, $owner, $asset, &$calls): void {
                try {
                    $producer->withCurrentMonthlyActual($owner, [$asset->id], '2024-02', 'EUR', 2, 'income_minor',
                        function () use (&$calls): array {
                            $calls++;
                            return [];
                        });
                    self::fail('Nested outer transaction accepted.');
                } catch (LogicException $error) {
                    self::assertStringContainsString('without an outer transaction', $error->getMessage());
                }
            });
            self::assertSame(1, $calls);
            $this->assertDatabaseCount('ledger_postings', 2);
            $this->assertDatabaseCount('ledger_period_verifications', 0);
            $this->assertDatabaseCount('transactions', 0);
        });
    }
}
