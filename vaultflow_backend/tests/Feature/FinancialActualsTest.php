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
}
