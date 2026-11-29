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
use App\Services\Accounting\CashFlowClassificationService;
use App\Services\Accounting\LedgerJournal;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\StatementImportApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class CashFlowClassificationTest extends TestCase
{
    use RefreshDatabase;

    private function asset(User $owner): Asset
    {
        return Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic flow account', 'type' => 'LIQUIDITY']);
    }

    public function test_empty_and_manual_journal_are_not_complete_external_cash_flow(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $range = new DateRange('2024-01-01', '2024-01-31');
        $service = app(CashFlowClassificationService::class);
        $empty = $service->forAccount($owner, $asset->id, $range);
        self::assertSame('unobserved', $empty['coverage']['source']['status']);
        self::assertSame([], $empty['denominations']);
        self::assertNull($empty['complete_external_totals']);
        $journal = app(LedgerJournal::class);
        $journal->post($owner, new ManualLedgerCommand('open', LedgerOperation::Opening, $asset->id, new MinorAmount(53, 'EUR', 2), '2024-01-01'));
        $journal->post($owner, new ManualLedgerCommand('deposit', LedgerOperation::Deposit, $asset->id, new MinorAmount(17, 'EUR', 2), '2024-01-31'));
        $journal->post($owner, new ManualLedgerCommand('outside', LedgerOperation::Deposit, $asset->id, new MinorAmount(29, 'EUR', 2), '2024-02-01'));
        $actual = $service->forAccount($owner, $asset->id, $range);
        self::assertSame(['count' => 1, 'credits_minor' => '17', 'debits_minor' => '0', 'net_minor' => '17'],
            $actual['denominations'][0]['buckets']['unclassified_posted']);
        self::assertNull($actual['savings_rate']);
        self::assertFalse($actual['qualified']);
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $service->forAccount(User::factory()->create(), $asset->id, $range);
    }

    public function test_documented_payment_moves_from_unposted_to_observed_without_double_counting(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $range = new DateRange('2024-04-01', '2024-04-30');
        $text = "Trade Republic\nStatement\nPeriod: 2024-04-01 - 2024-04-30\nCurrency: EUR\nOpening balance: 3.27\nClosing balance: 2.54\nTotal credits: 0.00\nTotal debits: 0.73\n2024-04-16|card_payment|Synthetic payment|-0.73|2.54||";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('cash.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $import = app(StatementImportApplication::class)->import($owner, $doc->id, 1, $asset->id);
        $id = DB::table('statement_import_rows')->where('statement_import_id', $import->id)->value('id');
        $service = app(CashFlowClassificationService::class);
        $before = $service->forAccount($owner, $asset->id, $range);
        self::assertSame('complete', $before['coverage']['source']['status']);
        self::assertSame('-73', $before['denominations'][0]['buckets']['unposted_evidence']['net_minor']);
        $journal = app(LedgerJournal::class);
        $journal->post($owner, new ManualLedgerCommand('open', LedgerOperation::Opening, $asset->id, new MinorAmount(327, 'EUR', 2), '2024-04-01'));
        app(FinancialPostingPort::class)->post($journal->prepareStatementMovement($owner, $id, 'payment'));
        $after = $service->forAccount($owner, $asset->id, $range);
        self::assertSame(['card_payment_observed'], array_keys($after['denominations'][0]['buckets']));
        self::assertSame('73', $after['denominations'][0]['buckets']['card_payment_observed']['debits_minor']);
        self::assertNull($after['complete_external_totals']);
        DB::table('financial_documents')->where('id', $doc->id)->update(['status' => 'pending']);
        $stale = $service->forAccount($owner, $asset->id, $range);
        self::assertSame('unobserved', $stale['coverage']['source']['status']);
        self::assertSame(['review_required_posted'], array_keys($stale['denominations'][0]['buckets']));
        self::assertNull($stale['complete_external_totals']);
    }
}
