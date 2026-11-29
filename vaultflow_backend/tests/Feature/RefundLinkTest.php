<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\Reconciliation\FinancialPostingPort;
use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\DateRange;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\AccountingPeriodVerificationService;
use App\Services\Accounting\CashFlowClassificationService;
use App\Services\Accounting\EconomicClassificationRegistry;
use App\Services\Accounting\FinancialAnalyticsService;
use App\Services\Accounting\LedgerJournal;
use App\Services\Accounting\RefundLinkRegistry;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\StatementImportApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class RefundLinkTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(bool $excess = false): array
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic refund account', 'type' => 'LIQUIDITY']);
        $closing = $excess ? '9.27' : '7.90';
        $credits = $excess ? '2.97' : '1.60';
        $text = "Trade Republic\nStatement\nPeriod: 2024-07-01 - 2024-07-31\nCurrency: EUR\nOpening balance: 9.13\nClosing balance: $closing\nTotal credits: $credits\nTotal debits: 2.83\n2024-07-03|card_payment|Synthetic purchase|-2.83|6.30||\n2024-07-08|refund|Synthetic partial refund|0.71|7.01||\n2024-07-19|refund|Synthetic second refund|0.89|7.90||";
        if ($excess) {
            $text .= "\n2024-07-23|refund|Synthetic excess refund|1.37|9.27||";
        }
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('refund.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $import = app(StatementImportApplication::class)->import($owner, $doc->id, 1, $asset->id);
        $journal = app(LedgerJournal::class);
        $journal->post($owner, new ManualLedgerCommand('open', LedgerOperation::Opening, $asset->id, new MinorAmount(913, 'EUR', 2), '2024-07-01'));
        $ids = [];
        foreach (DB::table('statement_import_rows')->where('statement_import_id', $import->id)->orderBy('booking_date')->pluck('id') as $i => $row) {
            $ids[] = app(FinancialPostingPort::class)->post($journal->prepareStatementMovement($owner, $row, 'post-'.$i))->postingId;
        }
        $classification = app(EconomicClassificationRegistry::class)->manual($owner, $ids[0], 0, 'classify', 'expense', 'Synthetic decision');

        return [$owner, $asset, $ids, $classification['id'], $doc->id];
    }

    public function test_partial_refunds_reduce_verified_expense_and_never_increase_income(): void
    {
        [$owner, $asset, $ids, $classification, $doc] = $this->fixture();
        $registry = app(RefundLinkRegistry::class);
        $a = $registry->link($owner, $asset->id, $ids[1], $ids[0], $classification, 'link-a', 'Synthetic link');
        self::assertTrue($registry->link($owner, $asset->id, $ids[1], $ids[0], $classification, 'link-a', 'Synthetic link')['replayed']);
        $registry->link($owner, $asset->id, $ids[2], $ids[0], $classification, 'link-b', 'Synthetic link');
        $this->assertDatabaseCount('ledger_refund_links', 2);
        $this->assertDatabaseCount('ledger_postings', 4);
        app(AccountingPeriodVerificationService::class)->closeVerifiedMonth($owner, $asset->id, '2024-07', 'verify', 'Synthetic verification');
        $result = app(FinancialAnalyticsService::class)->actualMonth($owner, [$asset->id], '2024-07', 'EUR', 2);
        self::assertTrue($result['qualified']);
        self::assertSame(['income_minor' => '0', 'net_expense_minor' => '123', 'savings_minor' => '-123', 'savings_rate_percent' => null], $result['actual']);
        self::assertSame(790, app(LedgerJournal::class)->balance($owner, $asset->id)->minor);
        DB::table('financial_documents')->where('id', $doc)->update(['status' => 'pending']);
        self::assertNull(app(FinancialAnalyticsService::class)->actualMonth($owner, [$asset->id], '2024-07', 'EUR', 2)['actual']);
        $this->assertDatabaseHas('ledger_refund_links', ['id' => $a['id']]);
    }

    public function test_cap_duplicate_and_stale_classification_fail_closed(): void
    {
        [$owner, $asset, $ids, $classification] = $this->fixture(true);
        $registry = app(RefundLinkRegistry::class);
        $a = $registry->link($owner, $asset->id, $ids[1], $ids[0], $classification, 'link-a', 'Synthetic link');
        $registry->link($owner, $asset->id, $ids[2], $ids[0], $classification, 'link-b', 'Synthetic link');
        foreach ([
            fn () => $registry->link($owner, $asset->id, $ids[3], $ids[0], $classification, 'excess', 'Synthetic link'),
            fn () => $registry->link($owner, $asset->id, $ids[1], $ids[0], $classification, 'duplicate', 'Synthetic link'),
            fn () => $registry->link($owner, $asset->id, $ids[1], $ids[0], $classification, 'link-a', 'Changed reason'),
        ] as $invalid) {
            try {
                $invalid();
                self::fail('Invalid refund link accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('ledger_refund_links', 2);
            }
        }
        app(EconomicClassificationRegistry::class)->manual($owner, $ids[0], 1, 'reclassify', 'unclassified', 'Synthetic review');
        $flow = app(CashFlowClassificationService::class)->forAccount($owner, $asset->id, new DateRange('2024-07-01', '2024-07-31'));
        self::assertSame('160', $flow['denominations'][0]['buckets']['review_required_posted']['credits_minor']);
        self::assertSame('137', $flow['denominations'][0]['buckets']['refund_unallocated']['credits_minor']);
        try {
            DB::transaction(fn () => DB::table('ledger_refund_links')->where('id', $a['id'])->delete());
            self::fail('Refund history removed.');
        } catch (\Illuminate\Database\QueryException $error) {
            self::assertSame('23514', $error->errorInfo[0]);
        }
        $this->assertDatabaseCount('ledger_refund_links', 2);
        self::assertSame(927, app(LedgerJournal::class)->balance($owner, $asset->id)->minor);
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $registry->link(User::factory()->create(), $asset->id, $ids[3], $ids[0], $classification, 'foreign', 'Synthetic link');
    }
}
