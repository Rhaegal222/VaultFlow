<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\Alerts\MonthlyActualEvidenceSource;
use App\Contracts\Reconciliation\FinancialPostingPort;
use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use App\Services\Accounting\AccountingPeriodVerificationService;
use App\Services\Accounting\EconomicClassificationRegistry;
use App\Services\Accounting\FinancialAlertEvidence;
use App\Services\Accounting\LedgerJournal;
use App\Services\Alerts\AlertIncidentEvaluationService;
use App\Services\Alerts\AlertIncidentJournal;
use App\Services\Alerts\P3LockedMonthlyActualEvidenceSource;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\StatementImportApplication;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use App\Models\Asset;
use App\Models\User;
use App\Services\Alerts\MonthlyActualAlertEvaluationService;
use App\Services\Alerts\MonthlyActualAlertEvaluator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Tests\TestCase;
use Tests\Support\SyntheticPostgresDatabase;

final class MonthlyActualAlertEvaluationServiceTest extends TestCase
{
    /** Committed synthetic fixtures; full migration only in the dedicated lease. */
    private function isolated(\Closure $scenario): void
    {
        SyntheticPostgresDatabase::run(fn () => $this->isolatedInLease($scenario));
    }

    private function isolatedInLease(\Closure $scenario): void
    {
        self::assertSame('testing', app()->environment());
        self::assertSame('pgsql', config('database.default'));
        self::assertSame(SyntheticPostgresDatabase::current(), config('database.connections.pgsql.database'));
        self::assertEmpty(config('database.connections.pgsql.url'));
        self::assertSame(SyntheticPostgresDatabase::current(), DB::selectOne('SELECT current_database() AS name')->name);
        self::assertSame(0, DB::transactionLevel());
        self::assertFalse(DB::connection()->getPdo()->inTransaction());
        $original = config('database.connections.pgsql.search_path');
        self::assertSame('public', $original);
        $schema = 'p5_alert_scope_'.bin2hex(random_bytes(12));
        self::assertMatchesRegularExpression('/^p5_alert_scope_[0-9a-f]{24}$/D', $schema);
        SyntheticPostgresDatabase::requireCleanupConfirmation();
        DB::statement('CREATE SCHEMA "'.$schema.'"');
        try {
            config(['database.connections.pgsql.search_path' => $schema]);
            DB::purge('pgsql');
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            self::assertSame([], DB::select('SELECT tablename FROM pg_tables WHERE schemaname = ?', [$schema]));
            $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            self::assertSame(SyntheticPostgresDatabase::current(), DB::selectOne('SELECT current_database() AS name')->name);
            self::assertSame(0, DB::transactionLevel());
            $scenario();
        } finally {
            self::assertSame(SyntheticPostgresDatabase::current(), DB::selectOne('SELECT current_database() AS name')->name);
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            self::assertSame(0, DB::transactionLevel());
            self::assertFalse(DB::connection()->getPdo()->inTransaction());
            DB::purge('pgsql');
            config(['database.connections.pgsql.search_path' => $original]);
            self::assertSame(SyntheticPostgresDatabase::current(), DB::selectOne('SELECT current_database() AS name')->name);
            self::assertSame('public', DB::selectOne('SELECT current_schema() AS name')->name);
            self::assertSame(0, DB::transactionLevel());
            self::assertFalse(DB::connection()->getPdo()->inTransaction());
            DB::statement('DROP SCHEMA "'.$schema.'" CASCADE');
            self::assertSame([], DB::select('SELECT nspname FROM pg_namespace WHERE nspname = ?', [$schema]));
            SyntheticPostgresDatabase::confirmCleanup();
        }
    }

    private function fixture(): array
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic alert account', 'type' => 'LIQUIDITY']);
        $rule = ['owner_id' => $owner->id, 'metric' => 'income_minor', 'month' => '2024-02',
            'period' => ['start' => '2024-02-01', 'end' => '2024-02-29'],
            'currency' => 'EUR', 'scale' => 2, 'required_asset_ids' => [$asset->id],
            'threshold_minor' => '0', 'operator' => 'eq'];
        return [$owner, $asset, $rule];
    }

    private function source(): MonthlyActualEvidenceSource
    {
        return new class implements MonthlyActualEvidenceSource {
            public array $calls = [];
            public string $state = 'known';

            public function monthlyActual(User $owner, array $assetIds, string $month, string $currency, int $scale, string $metric): array
            {
                $this->calls[] = [$owner->id, $assetIds, $month, $currency, $scale, $metric];
                if ($this->state === 'error') {
                    throw new RuntimeException('Synthetic producer failure.');
                }
                return ['contract' => 'scoped_monthly_actual_alert_evidence_v1', 'status' => $this->state,
                    'metric' => $metric, 'month' => $month, 'period' => ['start' => '2024-02-01', 'end' => '2024-02-29'],
                    'currency' => $currency, 'scale' => $scale, 'required_asset_ids' => $assetIds,
                    'scope_is_owner_wide' => false, 'posting_authority' => false, 'notification_authority' => false,
                    'value_minor' => $this->state === 'known' ? '0' : null,
                    'blockers' => $this->state === 'known' ? [] : ['synthetic-unqualified'],
                    'attestations' => array_map(static fn ($id) => ['asset_id' => $id,
                        'current_validity' => 'current', 'attestation_id' => 'synthetic-attestation',
                        'attestation_digest' => str_repeat('a', 64)], $assetIds)];
            }
        };
    }

    public function test_fresh_trusted_source_is_queried_for_each_owner_scoped_evaluation(): void
    {
        $this->isolated(function (): void {
            [$owner, $asset, $rule] = $this->fixture();
            $source = $this->source();
            $service = new MonthlyActualAlertEvaluationService($source, new MonthlyActualAlertEvaluator());
            self::assertTrue($service->evaluate($owner, $rule)['matches']);
            foreach (['stale', 'unknown', 'error'] as $state) {
                $source->state = $state;
                $result = $service->evaluate($owner, $rule);
                self::assertSame($state, $result['evidence_status']);
                self::assertNull($result['matches']);
                self::assertFalse($result['notification_authority']);
                self::assertFalse($result['resolution_authority']);
            }
            self::assertSame(array_fill(0, 4, [$owner->id, [$asset->id], '2024-02', 'EUR', 2, 'income_minor']), $source->calls);
        });
    }

    public function test_foreign_missing_and_invalid_scope_never_reach_producer(): void
    {
        $this->isolated(function (): void {
            [$owner, $asset, $rule] = $this->fixture();
            $other = User::factory()->create();
            $foreign = Asset::create(['user_id' => $other->id, 'name' => 'Synthetic foreign account', 'type' => 'LIQUIDITY']);
            $source = $this->source();
            $service = new MonthlyActualAlertEvaluationService($source, new MonthlyActualAlertEvaluator());
            foreach ([$foreign->id, '00000000-0000-4000-8000-000000000001'] as $id) {
                $result = $service->evaluate($owner, array_replace($rule, ['required_asset_ids' => [$id]]));
                self::assertSame('error', $result['evidence_status']);
                self::assertNull($result['matches']);
            }
            foreach ([[$other, $rule], [$owner, array_replace($rule, ['operator' => null])]] as [$actor, $invalid]) {
                try {
                    $service->evaluate($actor, $invalid);
                    self::fail('Invalid owner or rule admitted.');
                } catch (InvalidArgumentException) {
                    self::assertSame([], $source->calls);
                }
            }
            try {
                DB::transaction(fn () => $service->evaluate($owner, $rule));
                self::fail('Existing transaction admitted.');
            } catch (LogicException) {
                self::assertSame([], $source->calls);
            }
            self::assertSame([], $source->calls);
        });
    }

    public function test_real_locked_producer_preserves_unknown_known_zero_and_atomic_incident_history(): void
    {
        $this->isolated(function (): void {
            [$owner, $asset, $rule] = $this->fixture();
            $evaluator = new MonthlyActualAlertEvaluator();
            $adapter = new P3LockedMonthlyActualEvidenceSource(app(FinancialAlertEvidence::class), $evaluator);
            $journal = app(AlertIncidentJournal::class);
            $service = new AlertIncidentEvaluationService($adapter, $evaluator, $journal);
            $ruleId = (string) Str::uuid();

            // Reuse the canonical P3 synthetic statement grammar and verification lifecycle.
            $text = "Trade Republic\nStatement\nPeriod: 2024-02-01 - 2024-02-29\nCurrency: EUR\nOpening balance: 6.43\nClosing balance: 5.26\nTotal credits: 0.00\nTotal debits: 1.17\n2024-02-11|card_payment|Synthetic actuals debit|-1.17|5.26||";
            $document = app(DocumentIngestionService::class)->ingest($owner,
                UploadedFile::fake()->createWithContent('alert-actuals.txt', $text));
            app(DocumentProcessingService::class)->process($owner, $document->id);
            app(DocumentReviewService::class)->decide($owner, $document->id, 1, 'confirm');
            $import = app(StatementImportApplication::class)->import($owner, $document->id, 1, $asset->id);
            $row = DB::table('statement_import_rows')->where('statement_import_id', $import->id)->value('id');
            $ledger = app(LedgerJournal::class);
            $ledger->post($owner, new ManualLedgerCommand('open', LedgerOperation::Opening,
                $asset->id, new MinorAmount(643, 'EUR', 2), '2024-02-01'));
            $posting = app(FinancialPostingPort::class)->post($ledger->prepareStatementMovement($owner, $row, 'payment'));
            app(EconomicClassificationRegistry::class)->manual($owner, $posting->postingId, 0,
                'expense', 'expense', 'Synthetic decision');

            $unknownId = (string) Str::uuid();
            $unknown = $service->evaluate($owner, $unknownId, $ruleId, 1, $rule, false);
            self::assertSame('unqualified', $unknown['transition']);
            $this->assertDatabaseHas('alert_observation_receipts', ['user_id' => $owner->id,
                'observation_id' => $unknownId, 'evidence_status' => 'unknown', 'matches' => null]);
            self::assertFalse($unknown['notification_authority']);
            self::assertNull($unknown['held_event_id']);

            app(AccountingPeriodVerificationService::class)->closeVerifiedMonth($owner, $asset->id,
                '2024-02', 'verify', 'Synthetic verification');
            $id = (string) Str::uuid();
            $opened = $service->evaluate($owner, $id, $ruleId, 1, $rule, false);
            self::assertSame('opened', $opened['transition']);
            $this->assertDatabaseHas('alert_observation_receipts', ['user_id' => $owner->id,
                'observation_id' => $id, 'evidence_status' => 'known', 'matches' => true]);
            self::assertFalse($opened['posting_authority']);
            self::assertFalse($opened['notification_authority']);
            self::assertNull($opened['held_event_id']);
            self::assertSame($opened, $service->evaluate($owner, $id, $ruleId, 1, $rule, false));

            // A callback that has written the journal must roll back with the producer.
            $failedId = (string) Str::uuid();
            $calls = 0;
            try {
                $adapter->withCurrentMonthlyActual($owner, $rule,
                    function (array $evidence) use ($journal, $owner, $rule, $ruleId, $failedId, &$calls): array {
                        $calls++;
                        self::assertSame(1, DB::transactionLevel());
                        self::assertSame('known', $evidence['status']);
                        self::assertSame('0', $evidence['value_minor']);
                        $result = $journal->recordLocked($owner, $failedId, $ruleId, 1, $rule, $evidence, false);
                        self::assertSame('still_open', $result['transition']);
                        throw new RuntimeException('Synthetic journal rollback.');
                    });
                self::fail('Callback failure was swallowed.');
            } catch (RuntimeException $error) {
                self::assertSame('Synthetic journal rollback.', $error->getMessage());
            }
            self::assertSame(1, $calls);
            self::assertSame(0, DB::transactionLevel());
            $this->assertDatabaseMissing('alert_observation_receipts', ['observation_id' => $failedId]);
            $this->assertDatabaseMissing('alert_incident_evaluations', ['observation_id' => $failedId]);

            $other = User::factory()->create();
            $foreign = Asset::create(['user_id' => $other->id, 'name' => 'Synthetic foreign account', 'type' => 'LIQUIDITY']);
            try {
                $adapter->withCurrentMonthlyActual($owner, array_replace($rule, ['required_asset_ids' => [$foreign->id]]),
                    function () use (&$calls): array { $calls++; return []; });
                self::fail('Foreign scope reached the consumer.');
            } catch (ModelNotFoundException) {
                self::assertSame(1, $calls);
            }
            try {
                $adapter->withCurrentMonthlyActual($other, $rule,
                    function () use (&$calls): array { $calls++; return []; });
                self::fail('Foreign owner rule reached the consumer.');
            } catch (InvalidArgumentException) {
                self::assertSame(1, $calls);
            }
            self::assertSame(0, DB::transactionLevel());
            $this->assertDatabaseCount('alert_incident_evaluations', 2);
            $this->assertDatabaseCount('alert_observation_receipts', 2);
            $this->assertDatabaseCount('alert_held_outbox', 0);
            $this->assertDatabaseCount('ledger_postings', 2);
            $this->assertDatabaseCount('transactions', 0);
        });
    }
}
