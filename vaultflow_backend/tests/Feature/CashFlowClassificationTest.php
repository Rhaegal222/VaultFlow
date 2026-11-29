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
use App\Models\Transaction;
use App\Services\Transactions\LegacyTransferReview;
use Illuminate\Support\Str;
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

    public function test_legacy_quarantine_inbound_and_linked_rows_never_become_posted_cash_flow(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $a = $this->asset($owner);
        $b = $this->asset($owner);
        $make = fn (User $u, array $fields = []) => Transaction::create(array_replace([
            'user_id' => $u->id, 'date' => '2024-06-15', 'type' => 'INCOME',
            'currency' => 'EUR', 'amount' => '0.41', 'description' => 'Synthetic legacy evidence',
            'to_asset_id' => $a->id,
        ], $fields));
        $target = $make($owner);
        $linked = $make($owner, ['matched_transfer_id' => $target->id]);
        $inboundOnly = $make($owner);
        $foreign = $make($other, ['to_asset_id' => null, 'matched_transfer_id' => $inboundOnly->id]);
        $held = $make($owner, ['is_internal_transfer' => true]);
        $review = new LegacyTransferReview();
        $operation = (string) Str::uuid();
        $review->request($owner, $held->id, $operation, 'Synthetic hold');
        $review->quarantine($owner, $held->id, $operation);
        $make($owner, ['is_internal_transfer' => true]);
        $make($owner);
        $make($owner, ['currency' => null]);
        $make($owner, ['type' => 'SET']);
        $make($owner, ['date' => '2024-07-01']);
        $make($owner, ['to_asset_id' => $b->id]);
        $service = app(CashFlowClassificationService::class);
        $journal = app(LedgerJournal::class);
        $journal->post($owner, new ManualLedgerCommand('open', LedgerOperation::Opening, $a->id, new MinorAmount(92, 'EUR', 2), '2024-06-01'));
        $journal->post($owner, new ManualLedgerCommand('manual', LedgerOperation::Deposit, $a->id, new MinorAmount(41, 'EUR', 2), '2024-06-15'));
        $actual = $service->forAccount($owner, $a->id, new DateRange('2024-06-01', '2024-06-30'));
        self::assertSame(['unresolved_transfer' => 4, 'legacy_transfer_flag' => 1,
            'unqualified_money' => 1, 'other' => 1, 'external_candidate' => 1], $actual['legacy_evidence']['counts']);
        self::assertFalse($actual['legacy_evidence']['included_in_postings']);
        self::assertSame(['unclassified_posted'], array_keys($actual['denominations'][0]['buckets']));
        self::assertSame('41', $actual['denominations'][0]['buckets']['unclassified_posted']['net_minor']);
        self::assertNull($actual['complete_external_totals']);
        self::assertNull($actual['savings_rate']);
        self::assertSame($target->id, $linked->refresh()->matched_transfer_id);
        self::assertSame($inboundOnly->id, $foreign->refresh()->matched_transfer_id);
        self::assertTrue($held->refresh()->is_internal_transfer);
        $this->assertDatabaseHas('legacy_transfer_quarantine', ['user_id' => $owner->id, 'movement_id' => $held->id]);
        $this->assertDatabaseCount('transactions', 11);
        $this->assertDatabaseCount('ledger_postings', 2);
    }

    public function test_manual_internal_transfer_and_correction_are_not_external_income_or_expense(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner);
        $b = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        foreach ([$a, $b] as $asset) {
            $journal->post($owner, new ManualLedgerCommand('open-'.$asset->id, LedgerOperation::Opening,
                $asset->id, new MinorAmount(89, 'EUR', 2), '2024-08-01'));
        }
        $receipt = $journal->post($owner, new ManualLedgerCommand('move', LedgerOperation::Transfer,
            $a->id, new MinorAmount(37, 'EUR', 2), '2024-08-03', $b->id));
        $journal->reverse($owner, $receipt->postingId, 'reverse', '2024-08-04', 'Synthetic correction');
        $service = app(CashFlowClassificationService::class);
        foreach ([[$a, '-37', '37'], [$b, '37', '-37']] as [$asset, $transfer, $correction]) {
            $result = $service->forAccount($owner, $asset->id, new DateRange('2024-08-01', '2024-08-31'));
            $buckets = $result['denominations'][0]['buckets'];
            self::assertSame(['accounting_correction', 'manual_internal_transfer'], array_keys($buckets));
            self::assertSame($transfer, $buckets['manual_internal_transfer']['net_minor']);
            self::assertSame($correction, $buckets['accounting_correction']['net_minor']);
            self::assertNull($result['complete_external_totals']);
        }
    }

    public function test_aggregate_exact_decimal_strings_can_exceed_native_integer_range(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        $journal->post($owner, new ManualLedgerCommand('open', LedgerOperation::Opening,
            $asset->id, new MinorAmount(0, 'EUR', 2), '2024-09-01'));
        foreach ([LedgerOperation::Deposit, LedgerOperation::Withdrawal, LedgerOperation::Deposit] as $i => $kind) {
            $journal->post($owner, new ManualLedgerCommand('cycle-'.$i, $kind,
                $asset->id, new MinorAmount(PHP_INT_MAX, 'EUR', 2), '2024-09-02'));
        }
        $actual = app(CashFlowClassificationService::class)->forAccount($owner, $asset->id, new DateRange('2024-09-01', '2024-09-30'));
        self::assertSame(['count' => 3, 'credits_minor' => '18446744073709551614',
            'debits_minor' => '9223372036854775807', 'net_minor' => '9223372036854775807'],
            $actual['denominations'][0]['buckets']['unclassified_posted']);
        self::assertNull($actual['complete_external_totals']);
    }
}
