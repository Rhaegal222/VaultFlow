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
use App\Services\Accounting\FinancialAnalyticsService;
use App\Services\Accounting\LedgerJournal;
use App\Services\Accounting\SavingsMeasurementService;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\StatementImportApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class FinancialActualsTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_qualified_month_preserves_negative_saving_and_undefined_ratio(): void
    {
        [$owner, $asset] = $this->fixture();
        $analytics = app(FinancialAnalyticsService::class);
        $before = $analytics->actualMonth($owner, [$asset->id], '2024-02', 'EUR', 2);
        self::assertFalse($before['qualified']);
        self::assertNull($before['actual']);
        self::assertSame(['income_minor' => '0', 'expense_minor' => '117'], $before['accounts'][0]['observed_accepted_subtotal']);
        app(AccountingPeriodVerificationService::class)->closeVerifiedMonth($owner, $asset->id, '2024-02', 'verify', 'Synthetic verification');
        $after = $analytics->actualMonth($owner, [$asset->id], '2024-02', 'EUR', 2);
        self::assertTrue($after['qualified']);
        self::assertSame(['income_minor' => '0', 'net_expense_minor' => '117', 'savings_minor' => '-117',
            'savings_rate_percent' => null], $after['actual']);
        self::assertFalse($after['scope_is_owner_wide']);
        self::assertNull($after['net_worth']);
        $sample = app(SavingsMeasurementService::class)->measure($owner, [$asset->id], '2024-01', '2024-03', 2,
            'EUR', 2, new MinorAmount(8, 'EUR', 2));
        self::assertSame(1, $sample['sample_count']);
        self::assertSame(['numerator' => '-117', 'denominator' => '1'], $sample['measured_monthly_savings_minor']);
        self::assertSame(['2024-03', '2024-01'], array_column($sample['excluded'], 'month'));
        self::assertNull($sample['weighted_savings_rate_percent']);
        self::assertSame('8', $sample['declared_estimate_monthly_minor']);
        $this->assertDatabaseCount('ledger_period_verifications', 1);
    }

    public function test_alert_evidence_distinguishes_known_zero_unknown_stale_and_producer_errors(): void
    {
        [$owner, $asset, $doc] = $this->fixture();
        $alerts = app(\App\Services\Accounting\FinancialAlertEvidence::class);
        $scope = [$asset->id];
        $unknown = $alerts->monthlyActual($owner, $scope, '2024-02', 'EUR', 2, 'income_minor');
        self::assertSame('unknown', $unknown['status']);
        self::assertNull($unknown['value_minor']);
        self::assertNull($unknown['attestations'][0]['attestation_id']);
        self::assertSame(['start' => '2024-02-01', 'end' => '2024-02-29'], $unknown['period']);

        $verify = app(AccountingPeriodVerificationService::class);
        $receipt = $verify->closeVerifiedMonth($owner, $asset->id, '2024-02', 'verify', 'Synthetic verification');
        $known = $alerts->monthlyActual($owner, $scope, '2024-02', 'EUR', 2, 'income_minor');
        self::assertSame('known', $known['status']);
        self::assertSame('0', $known['value_minor']);
        self::assertSame('EUR', $known['currency']);
        self::assertSame(2, $known['scale']);
        self::assertSame($scope, $known['required_asset_ids']);
        self::assertSame($receipt['id'], $known['attestations'][0]['attestation_id']);
        self::assertSame($receipt['evidence_digest'], $known['attestations'][0]['attestation_digest']);
        self::assertSame([], $known['blockers']);
        self::assertFalse($known['scope_is_owner_wide']);
        self::assertFalse($known['posting_authority']);
        self::assertFalse($known['notification_authority']);
        self::assertSame('117', $alerts->monthlyActual($owner, $scope, '2024-02', 'EUR', 2, 'net_expense_minor')['value_minor']);
        self::assertSame('-117', $alerts->monthlyActual($owner, $scope, '2024-02', 'EUR', 2, 'savings_minor')['value_minor']);

        $other = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic unobserved alert account', 'type' => 'LIQUIDITY']);
        foreach ([
            $alerts->monthlyActual($owner, [$asset->id, $other->id], '2024-02', 'EUR', 2, 'income_minor'),
            $alerts->monthlyActual($owner, $scope, '2024-03', 'EUR', 2, 'income_minor'),
            $alerts->monthlyActual($owner, $scope, '2024-02', 'USD', 2, 'income_minor'),
        ] as $unqualified) {
            self::assertSame('unknown', $unqualified['status']);
            self::assertNull($unqualified['value_minor']);
            self::assertNotEmpty($unqualified['blockers']);
        }

        foreach ([
            fn () => $alerts->monthlyActual($owner, $scope, '2024-02', 'EUR', 2, 'net_worth'),
            fn () => $alerts->monthlyActual($owner, $scope, '2024-13', 'EUR', 2, 'income_minor'),
            fn () => $alerts->monthlyActual($owner, [], '2024-02', 'EUR', 2, 'income_minor'),
        ] as $invalid) {
            try {
                $invalid();
                self::fail('Invalid evidence request converted to successful observation.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('ledger_postings', 2);
            }
        }
        try {
            $alerts->monthlyActual(User::factory()->create(), $scope, '2024-02', 'EUR', 2, 'income_minor');
            self::fail('Foreign scope accepted.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            $this->assertDatabaseCount('ledger_postings', 2);
        }

        DB::statement('SET CONSTRAINTS ledger_canonical_sources_required IMMEDIATE');
        DB::table('financial_documents')->where('id', $doc)->update(['status' => 'pending']);
        $stale = $alerts->monthlyActual($owner, $scope, '2024-02', 'EUR', 2, 'income_minor');
        self::assertSame('stale', $stale['status']);
        self::assertNull($stale['value_minor']);
        self::assertSame('review_required', $stale['attestations'][0]['current_validity']);
        self::assertSame($receipt['id'], $stale['attestations'][0]['attestation_id']);
        self::assertSame($receipt, $verify->snapshot($owner, $asset->id, '2024-02'));
        $this->assertDatabaseCount('ledger_postings', 2);
        $this->assertDatabaseCount('ledger_period_verifications', 1);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_attested_but_unclassified_expense_and_missing_required_account_block_totals(): void
    {
        [$owner, $asset] = $this->fixture(false);
        app(AccountingPeriodVerificationService::class)->closeVerifiedMonth($owner, $asset->id, '2024-02', 'verify', 'Synthetic verification');
        $other = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic unobserved account', 'type' => 'LIQUIDITY']);
        $actual = app(FinancialAnalyticsService::class)->actualMonth($owner, [$asset->id, $other->id], '2024-02', 'EUR', 2);
        self::assertFalse($actual['qualified']);
        self::assertNull($actual['actual']);
        self::assertContains($asset->id.':unqualified_economic_bucket:card_payment_observed', $actual['blockers']);
        self::assertContains($other->id.':current_documentary_attestation_missing', $actual['blockers']);
        $sample = app(SavingsMeasurementService::class)->measure($owner, [$asset->id], '2024-02', '2024-02', 1, 'EUR', 2);
        self::assertSame(0, $sample['sample_count']);
        self::assertNull($sample['measured_monthly_savings_minor']);
    }

    public function test_invalidation_removes_month_from_measured_sample_without_deleting_attestation(): void
    {
        [$owner, $asset, $doc] = $this->fixture();
        $verification = app(AccountingPeriodVerificationService::class);
        $original = $verification->closeVerifiedMonth($owner, $asset->id, '2024-02', 'verify', 'Synthetic verification');
        DB::table('financial_documents')->where('id', $doc)->update(['status' => 'pending']);
        self::assertSame('review_required', $verification->currentVerification($owner, $asset->id, '2024-02')['current_validity']);
        self::assertSame($original, $verification->snapshot($owner, $asset->id, '2024-02'));
        $result = app(SavingsMeasurementService::class)->measure($owner, [$asset->id], '2024-02', '2024-02', 1, 'EUR', 2);
        self::assertSame(0, $result['sample_count']);
        self::assertNull($result['measured_monthly_savings_minor']);
        $this->assertDatabaseCount('ledger_period_verifications', 1);
        $this->assertDatabaseCount('ledger_postings', 2);
    }

    public function test_malformed_account_scope_rejected_before_comparison_or_query(): void
    {
        [$owner, $asset] = $this->fixture();
        $analytics = app(FinancialAnalyticsService::class);
        foreach ([[], [$asset->id, $asset->id], [false, 0], [new \stdClass(), $asset->id],
            [[$asset->id], $asset->id], ['account' => $asset->id], [strtoupper($asset->id)]] as $scope) {
            try {
                $analytics->actualMonth($owner, $scope, '2024-02', 'EUR', 2);
                self::fail('Malformed account scope accepted.');
            } catch (ValidationException $error) {
                self::assertArrayHasKey('accounts', $error->errors());
            }
        }
        $this->assertDatabaseCount('ledger_period_verifications', 0);
    }

    public function test_scope_and_denomination_fail_closed_and_ratios_are_exact(): void
    {
        [$owner, $asset] = $this->fixture();
        $analytics = app(FinancialAnalyticsService::class);
        app(AccountingPeriodVerificationService::class)->closeVerifiedMonth($owner, $asset->id, '2024-02', 'verify', 'Synthetic verification');
        self::assertNull($analytics->actualMonth($owner, [$asset->id], '2024-02', 'USD', 2)['actual']);
        self::assertSame(['numerator' => '2300', 'denominator' => '61'], FinancialAnalyticsService::ratio('23', '61'));
        self::assertNull(FinancialAnalyticsService::ratio('-7', '0'));
        try {
            $analytics->actualMonth($owner, [$asset->id, $asset->id], '2024-02', 'EUR', 2);
            self::fail('Duplicate scope accepted.');
        } catch (ValidationException) {
            self::assertTrue(true);
        }
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $analytics->actualMonth(User::factory()->create(), [$asset->id], '2024-02', 'EUR', 2);
    }

    public function test_cold_start_reacquisition_is_order_independent_and_preserves_distinct_equal_debits(): void
    {
        foreach (['financial_documents', 'statement_imports', 'statement_import_rows', 'ledger_accounts',
            'ledger_postings', 'ledger_period_closures', 'ledger_period_verifications', 'transactions', 'assets'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        // Independent expected values, not calculated from the application projection.
        $expected = [
            '2024-01' => [779, '74'],
            '2024-02' => [653, '126'],
            '2024-03' => [564, '89'],
        ];
        $chronological = $this->reconstructExpenseHistory(['2024-01', '2024-02', '2024-03'], false, $expected);
        $outOfOrder = $this->reconstructExpenseHistory(['2024-03', '2024-01', '2024-02'], true, $expected);
        // Compare semantic results only, not owner-specific UUIDs or recorded timestamps.
        self::assertSame($chronological, $outOfOrder);
        $this->assertDatabaseCount('financial_documents', 6);
        $this->assertDatabaseCount('statement_imports', 6);
        $this->assertDatabaseCount('statement_import_rows', 8);
        $this->assertDatabaseCount('ledger_postings', 10);
        $this->assertDatabaseCount('ledger_posting_sources', 8);
        $this->assertDatabaseCount('ledger_classification_revisions', 8);
        $this->assertDatabaseCount('ledger_period_verifications', 6);
        $this->assertDatabaseCount('transactions', 0);
        DB::statement('SET CONSTRAINTS ledger_canonical_sources_required IMMEDIATE');
    }

    private function reconstructExpenseHistory(array $acquisitionOrder, bool $exerciseGap, array $expected): array
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic reconstruction account', 'type' => 'LIQUIDITY']);
        $journal = app(LedgerJournal::class);
        $verify = app(AccountingPeriodVerificationService::class);
        $analytics = app(FinancialAnalyticsService::class);
        $periods = app(\App\Services\Accounting\AccountingPeriodService::class);
        $port = app(FinancialPostingPort::class);
        $registry = app(EconomicClassificationRegistry::class);
        $journal->post($owner, new ManualLedgerCommand('open-history', LedgerOperation::Opening, $asset->id,
            new MinorAmount(853, 'EUR', 2), '2024-01-01'));
        $spec = [
            '2024-01' => ['31', '8.53', '7.79', '0.74',
                "2024-01-11|card_payment|Synthetic repeated purchase|-0.37|8.16||\n2024-01-11|card_payment|Synthetic repeated purchase|-0.37|7.79||"],
            '2024-02' => ['29', '7.79', '6.53', '1.26', '2024-02-19|card_payment|Synthetic purchase|-1.26|6.53||'],
            '2024-03' => ['31', '6.53', '5.64', '0.89', '2024-03-08|card_payment|Synthetic purchase|-0.89|5.64||'],
        ];
        $imports = [];
        $posted = [];
        $postMonth = function (string $month) use ($owner, $journal, $port, $registry, &$posted, &$imports): void {
            $rows = DB::table('statement_import_rows')->where('statement_import_id', $imports[$month])
                ->orderBy('source_row')->pluck('id')->all();
            self::assertCount($month === '2024-01' ? 2 : 1, $rows);
            self::assertCount(count($rows), array_unique($rows));
            foreach ($rows as $i => $row) {
                $key = $month.'-'.$i;
                $request = $journal->prepareStatementMovement($owner, $row, 'post-'.$key);
                $receipt = $port->post($request);
                self::assertFalse($receipt->replayed);
                $replay = $port->post($request);
                self::assertTrue($replay->replayed);
                self::assertSame($receipt->postingId, $replay->postingId);
                $decision = $registry->manual($owner, $receipt->postingId, 0, 'classify-'.$key, 'expense', 'Synthetic decision');
                self::assertSame($decision['id'], $registry->manual($owner, $receipt->postingId, 0,
                    'classify-'.$key, 'expense', 'Synthetic decision')['id']);
                $posted[] = $receipt->postingId;
            }
        };
        foreach ($acquisitionOrder as $month) {
            [$day, $opening, $closing, $debits, $lines] = $spec[$month];
            $text = "Trade Republic\nStatement\nPeriod: $month-01 - $month-$day\nCurrency: EUR\nOpening balance: $opening\nClosing balance: $closing\nTotal credits: 0.00\nTotal debits: $debits\n$lines";
            $upload = fn () => app(DocumentIngestionService::class)->ingest($owner,
                UploadedFile::fake()->createWithContent('history.txt', $text));
            $doc = $upload();
            app(DocumentProcessingService::class)->process($owner, $doc->id);
            app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
            $import = app(StatementImportApplication::class)->import($owner, $doc->id, 1, $asset->id);
            self::assertSame('staged', $import->status);
            self::assertSame($doc->id, $upload()->id);
            $replay = app(StatementImportApplication::class)->import($owner, $doc->id, 1, $asset->id);
            self::assertTrue($replay->replayed);
            self::assertSame($import->id, $replay->id);
            $imports[$month] = $import->id;
            if ($exerciseGap && $month === '2024-01') {
                $postMonth($month);
                $verify->closeVerifiedMonth($owner, $asset->id, $month, 'verify-'.$month, 'Synthetic verification');
                $missing = $analytics->actualMonth($owner, [$asset->id], '2024-02', 'EUR', 2);
                self::assertNull($missing['actual']);
                self::assertNull($missing['accounts'][0]['coverage']['posted']);
                self::assertNull($analytics->actualMonth($owner, [$asset->id], '2024-03', 'EUR', 2)['actual']);
                try {
                    $verify->closeVerifiedMonth($owner, $asset->id, '2024-03', 'verify-2024-03', 'Synthetic verification');
                    self::fail('Skipped month accepted.');
                } catch (ValidationException) {
                    self::assertNull($periods->snapshot($owner, $asset->id, '2024-03'));
                    self::assertNull($verify->snapshot($owner, $asset->id, '2024-03'));
                }
            }
        }
        $semantic = [];
        foreach ($expected as $month => [$balance, $expense]) {
            if (! ($exerciseGap && $month === '2024-01')) {
                $postMonth($month);
                $verify->closeVerifiedMonth($owner, $asset->id, $month, 'verify-'.$month, 'Synthetic verification');
            }
            $replay = $verify->closeVerifiedMonth($owner, $asset->id, $month, 'verify-'.$month, 'Synthetic verification');
            self::assertTrue($replay['replayed']);
            self::assertSame($balance, $replay['evidence']['closing_minor']);
            self::assertSame($balance, $journal->balance($owner, $asset->id, $month.'-'.$spec[$month][0])->minor);
            $result = $analytics->actualMonth($owner, [$asset->id], $month, 'EUR', 2);
            self::assertTrue($result['qualified']);
            self::assertSame(['income_minor' => '0', 'net_expense_minor' => $expense, 'savings_minor' => '-'.$expense,
                'savings_rate_percent' => null], $result['actual']);
            self::assertSame('complete', $result['accounts'][0]['coverage']['posted']['status']);
            $semantic[$month] = ['balance' => $balance, 'actual' => $result['actual']];
        }
        self::assertCount(4, array_unique($posted));
        self::assertSame(564, $journal->balance($owner, $asset->id)->minor);
        $sample = app(SavingsMeasurementService::class)->measure($owner, [$asset->id], '2024-01', '2024-04', 4, 'EUR', 2);
        self::assertSame(3, $sample['sample_count']);
        self::assertSame(['2024-04'], array_column($sample['excluded'], 'month'));
        self::assertSame(['numerator' => '-289', 'denominator' => '3'], $sample['measured_monthly_savings_minor']);
        self::assertNull($sample['weighted_savings_rate_percent']);
        self::assertNull($analytics->actualMonth($owner, [$asset->id], '2024-04', 'EUR', 2)['actual']);
        $semantic['sample'] = $sample['measured_monthly_savings_minor'];
        return $semantic;
    }

    public function test_dossier_read_contract_preserves_qualification_and_never_promotes_observations(): void
    {
        [$owner, $asset, $doc] = $this->fixture();
        $reader = app(\App\Services\Accounting\FinancialDossierReadModel::class);
        $estimate = new MinorAmount(19, 'EUR', 2);
        $read = fn () => $reader->read($owner, [$asset->id], '2024-02', '2024-01', '2024-03', 3, 'EUR', 2, $estimate);
        $before = $read();
        self::assertSame('p3_financial_dossier_read', $before['contract']);
        self::assertSame(1, $before['contract_version']);
        self::assertFalse($before['scope_is_owner_wide']);
        self::assertFalse($before['immutable_snapshot']);
        self::assertFalse($before['posting_authority']);
        self::assertNull($before['net_worth']);
        self::assertNull($before['selected_month']['actual']);
        self::assertSame(['income_minor' => '0', 'expense_minor' => '117'], $before['selected_month']['accounts'][0]['observed_accepted_subtotal']);
        self::assertSame('117', $before['selected_month_observations'][0]['denominations'][0]['buckets']['accepted_documentary_cash_expense']['debits_minor']);
        self::assertNull($before['selected_month_observations'][0]['complete_external_totals']);
        self::assertFalse($before['selected_month_observations'][0]['legacy_evidence']['included_in_postings']);
        self::assertSame(0, $before['savings_measurement']['sample_count']);
        self::assertNull($before['savings_measurement']['measured_monthly_savings_minor']);
        self::assertSame('19', $before['savings_measurement']['declared_estimate_monthly_minor']);
        self::assertSame('owner_declared_not_measured', $before['savings_measurement']['estimate_basis']);
        $this->assertDatabaseCount('ledger_period_closures', 0);
        $this->assertDatabaseCount('ledger_period_verifications', 0);
        $verify = app(AccountingPeriodVerificationService::class);
        $original = $verify->closeVerifiedMonth($owner, $asset->id, '2024-02', 'verify', 'Synthetic verification');
        $after = $read();
        self::assertTrue($after['selected_month']['qualified']);
        self::assertSame(['income_minor' => '0', 'net_expense_minor' => '117', 'savings_minor' => '-117',
            'savings_rate_percent' => null], $after['selected_month']['actual']);
        self::assertSame([['start' => '2024-02-01', 'end' => '2024-02-29']],
            $after['selected_month']['accounts'][0]['coverage']['posted']['covered']);
        self::assertSame($after['selected_month']['actual'], $after['savings_measurement']['sample'][0]['actual']);
        self::assertSame(['numerator' => '-117', 'denominator' => '1'], $after['savings_measurement']['measured_monthly_savings_minor']);
        self::assertSame(['2024-03', '2024-01'], array_column($after['savings_measurement']['excluded'], 'month'));
        self::assertNull($after['savings_measurement']['weighted_savings_rate_percent']);
        self::assertSame($after, json_decode(json_encode($after, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR));
        $this->assertDatabaseCount('ledger_postings', 2);
        $this->assertDatabaseCount('ledger_classification_revisions', 1);
        DB::table('financial_documents')->where('id', $doc)->update(['status' => 'pending']);
        $stale = $read();
        self::assertNull($stale['selected_month']['actual']);
        self::assertNull($stale['selected_month']['accounts'][0]['coverage']['posted']);
        self::assertNull($stale['savings_measurement']['measured_monthly_savings_minor']);
        self::assertSame('19', $stale['savings_measurement']['declared_estimate_monthly_minor']);
        self::assertSame($original, $verify->snapshot($owner, $asset->id, '2024-02'));
        $this->assertDatabaseCount('ledger_period_verifications', 1);
        $this->assertDatabaseCount('ledger_postings', 2);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_dossier_read_requires_explicit_scope_and_rejects_foreign_accounts(): void
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic empty account', 'type' => 'LIQUIDITY']);
        $reader = app(\App\Services\Accounting\FinancialDossierReadModel::class);
        $empty = $reader->read($owner, [$asset->id], '2024-02', '2024-02', '2024-02', 1, 'EUR', 2);
        self::assertNull($empty['selected_month']['actual']);
        self::assertNull($empty['selected_month']['accounts'][0]['observed_accepted_subtotal']);
        self::assertSame([], $empty['selected_month_observations'][0]['denominations']);
        self::assertNull($empty['savings_measurement']['measured_monthly_savings_minor']);
        foreach ([
            fn () => $reader->read($owner, [], '2024-02', '2024-02', '2024-02', 1, 'EUR', 2),
            fn () => $reader->read($owner, [$asset->id], '2024-01', '2024-02', '2024-02', 1, 'EUR', 2),
            fn () => $reader->read($owner, [$asset->id], '2024-02', '2024-02', '2024-02', 121, 'EUR', 2),
            fn () => $reader->read($owner, [$asset->id, $asset->id], '2024-02', '2024-02', '2024-02', 1, 'EUR', 2),
            fn () => $reader->read($owner, [$asset->id], '2024-02', '2024-02', '2034-02', 1, 'EUR', 2),
            fn () => $reader->read($owner, [$asset->id], '2024-02', '2024-02', '2024-02', 1, 'EUR', 2,
                new MinorAmount(19, 'USD', 2)),
        ] as $invalid) {
            try {
                $invalid();
                self::fail('Invalid dossier scope accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('ledger_postings', 0);
            }
        }
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $reader->read(User::factory()->create(), [$asset->id], '2024-02', '2024-02', '2024-02', 1, 'EUR', 2);
    }

    public function test_budget_versions_compare_only_qualified_scoped_expense_and_keep_planning_groups_separate(): void
    {
        [$owner, $asset, $doc] = $this->fixture();
        $budget = app(\App\Services\Accounting\BudgetService::class);
        $uuid = fn () => (string) \Illuminate\Support\Str::uuid();
        $plan = $uuid();
        $group = $uuid();
        $items = [
            new \App\Data\Accounting\BudgetPlanItem($uuid(), $group, new MinorAmount(600, 'EUR', 2), \App\Enums\RecurrenceFrequency::Annual),
            new \App\Data\Accounting\BudgetPlanItem($uuid(), $group, new MinorAmount(37, 'EUR', 2), \App\Enums\RecurrenceFrequency::Monthly),
        ];
        $first = $budget->append($owner, $plan, 0, '2024-02', [$asset->id], 'EUR', 2, $items, 'plan-1');
        $replay = $budget->append($owner, $plan, 0, '2024-02', [$asset->id], 'EUR', 2, array_reverse($items), 'plan-1');
        self::assertTrue($replay['replayed']);
        self::assertSame($first['id'], $replay['id']);
        self::assertNull($budget->compare($owner, $plan, [$asset->id], '2024-01'));
        $before = $budget->compare($owner, $plan, [$asset->id], '2024-02');
        self::assertSame(['numerator' => '2088', 'denominator' => '24'], $before['planned_monthly_minor']);
        self::assertNull($before['actual_net_expense_minor']);
        self::assertNull($before['variance_minor']);
        self::assertSame($before['planned_monthly_minor'], $before['planned_groups'][0]['planned_monthly_minor']);
        self::assertNull($before['planned_groups'][0]['actual_minor']);
        self::assertFalse($before['category_actuals_supported']);
        app(AccountingPeriodVerificationService::class)->closeVerifiedMonth($owner, $asset->id, '2024-02', 'verify', 'Synthetic verification');
        $after = $budget->compare($owner, $plan, [$asset->id], '2024-02');
        self::assertSame('117', $after['actual_net_expense_minor']);
        self::assertSame(['numerator' => '720', 'denominator' => '24'], $after['variance_minor']);
        self::assertSame(['numerator' => '280800', 'denominator' => '2088'], $after['utilization_percent']);
        self::assertTrue($after['actual_qualified']);
        self::assertNull($after['planned_groups'][0]['variance_minor']);
        $next = $budget->append($owner, $plan, 1, '2024-03', [$asset->id], 'EUR', 2, [], 'plan-2');
        self::assertSame(2, $next['version']);
        self::assertSame($first['id'], $budget->compare($owner, $plan, [$asset->id], '2024-02')['plan']['id']);
        $march = $budget->compare($owner, $plan, [$asset->id], '2024-03');
        self::assertSame(['numerator' => '0', 'denominator' => '24'], $march['planned_monthly_minor']);
        self::assertNull($march['actual_net_expense_minor']);
        self::assertNull($march['utilization_percent']);
        $zero = $uuid();
        $budget->append($owner, $zero, 0, '2024-02', [$asset->id], 'EUR', 2, [], 'zero-plan');
        $zeroActual = $budget->compare($owner, $zero, [$asset->id], '2024-02');
        self::assertSame(['numerator' => '2808', 'denominator' => '24'], $zeroActual['variance_minor']);
        self::assertNull($zeroActual['utilization_percent']);
        DB::table('financial_documents')->where('id', $doc)->update(['status' => 'pending']);
        self::assertNull($budget->compare($owner, $plan, [$asset->id], '2024-02')['variance_minor']);
        $this->assertDatabaseCount('budget_plan_versions', 3);
        $this->assertDatabaseCount('ledger_postings', 2);
        $this->assertDatabaseCount('ledger_period_verifications', 1);
    }

    public function test_budget_rejects_duplicate_obligation_stale_version_scope_change_and_history_mutation(): void
    {
        [$owner, $asset] = $this->fixture();
        $budget = app(\App\Services\Accounting\BudgetService::class);
        $uuid = fn () => (string) \Illuminate\Support\Str::uuid();
        $plan = $uuid();
        $obligation = $uuid();
        $group = $uuid();
        $item = new \App\Data\Accounting\BudgetPlanItem($obligation, $group, new MinorAmount(11, 'EUR', 2), \App\Enums\RecurrenceFrequency::Monthly);
        $first = $budget->append($owner, $plan, 0, '2024-02', [$asset->id], 'EUR', 2, [$item], 'plan-1');
        $other = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic other account', 'type' => 'LIQUIDITY']);
        foreach ([
            fn () => $budget->append($owner, $plan, 1, '2024-03', [$asset->id], 'EUR', 2,
                [$item, new \App\Data\Accounting\BudgetPlanItem($obligation, $uuid(), $item->amount, $item->frequency)], 'duplicate'),
            fn () => $budget->append($owner, $plan, 0, '2024-03', [$asset->id], 'EUR', 2, [$item], 'stale'),
            fn () => $budget->append($owner, $plan, 1, '2024-02', [$asset->id], 'EUR', 2, [$item], 'same-month'),
            fn () => $budget->append($owner, $plan, 0, '2024-02', [$asset->id], 'EUR', 2, [], 'plan-1'),
            fn () => $budget->append($owner, $plan, 1, '2024-03', [$other->id], 'EUR', 2, [$item], 'scope'),
            fn () => $budget->append($owner, $plan, 1, '2024-03', [$asset->id], 'USD', 2, [$item], 'currency'),
            fn () => $budget->compare($owner, $plan, [$other->id], '2024-02'),
        ] as $invalid) {
            try {
                $invalid();
                self::fail('Invalid budget accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('budget_plan_versions', 1);
            }
        }
        try {
            DB::transaction(fn () => DB::table('budget_plan_versions')->where('id', $first['id'])->update(['version' => 7]));
            self::fail('Budget version mutated.');
        } catch (\Illuminate\Database\QueryException $error) {
            self::assertSame('23514', $error->errorInfo[0]);
        }
        $foreign = User::factory()->create();
        $foreignAsset = Asset::create(['user_id' => $foreign->id, 'name' => 'Synthetic foreign account', 'type' => 'LIQUIDITY']);
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $budget->compare($foreign, $plan, [$foreignAsset->id], '2024-02');
    }
}
