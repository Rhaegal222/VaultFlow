<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\Reconciliation\FinancialPostingPort;
use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Data\Reconciliation\DateRange;
use App\Services\Accounting\EconomicClassificationRegistry;
use App\Services\Accounting\CashFlowClassificationService;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\LedgerJournal;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\StatementImportApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class StandaloneLedgerPostingTest extends TestCase
{
    use RefreshDatabase;

    private function stage(User $owner, string $kind, bool $credit): array
    {
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic cash account', 'type' => 'LIQUIDITY']);
        $closing = $credit ? '8.19' : '6.01';
        $income = $credit ? '1.09' : '0.00';
        $expense = $credit ? '0.00' : '1.09';
        $amount = $credit ? '1.09' : '-1.09';
        $text = "Trade Republic\nStatement\nPeriod: 2024-01-01 - 2024-01-31\nCurrency: EUR\nOpening balance: 7.10\nClosing balance: $closing\nTotal credits: $income\nTotal debits: $expense\n2024-01-12|$kind|Synthetic movement|$amount|$closing||";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('cash.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $receipt = app(StatementImportApplication::class)->import($owner, $doc->id, 1, $asset->id);
        $journal = app(LedgerJournal::class);
        $journal->post($owner, new ManualLedgerCommand('open-'.$asset->id, LedgerOperation::Opening,
            $asset->id, new MinorAmount(710, 'EUR', 2), '2024-01-01'));

        return [$asset, DB::table('statement_import_rows')->where('statement_import_id', $receipt->id)->value('id')];
    }

    public function test_card_payment_tax_and_refund_post_as_exact_cash_deltas(): void
    {
        $owner = User::factory()->create();
        $journal = app(LedgerJournal::class);
        $port = app(FinancialPostingPort::class);
        foreach (['card_payment' => false, 'tax' => false, 'refund' => true] as $kind => $credit) {
            [$asset, $id] = $this->stage($owner, $kind, $credit);
            $request = $journal->prepareStatementMovement($owner, $id, 'post-'.$kind);
            $receipt = $port->post($request);
            self::assertFalse($receipt->replayed);
            self::assertTrue($port->post($request)->replayed);
            self::assertSame($credit ? 819 : 601, $journal->balance($owner, $asset->id)->minor);
            $this->assertDatabaseHas('ledger_postings', ['id' => $receipt->postingId, 'source_kind' => $kind,
                'canonical_movement_id' => $id, 'provenance' => 'p2_standalone']);
            $this->assertDatabaseHas('ledger_posting_sources', ['source_row_id' => $id, 'canonical_row_id' => $id]);
        }
        // RefreshDatabase normally rolls back; explicitly execute deferred completeness checks.
        DB::statement('SET CONSTRAINTS ledger_canonical_sources_required IMMEDIATE');
        $this->assertDatabaseCount('ledger_posting_sources', 3);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_transfer_and_unimplemented_income_are_not_inferred_as_standalone(): void
    {
        $owner = User::factory()->create();
        foreach (['transfer', 'interest', 'dividend'] as $kind) {
            [, $id] = $this->stage($owner, $kind, true);
            try {
                app(LedgerJournal::class)->prepareStatementMovement($owner, $id, 'post-'.$kind);
                self::fail('Unsupported source kind accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('ledger_posting_sources', 0);
            }
        }
    }

    public function test_duplicate_key_cannot_create_another_standalone_posting(): void
    {
        $owner = User::factory()->create();
        [$asset, $id] = $this->stage($owner, 'card_payment', false);
        $journal = app(LedgerJournal::class);
        $port = app(FinancialPostingPort::class);
        $port->post($journal->prepareStatementMovement($owner, $id, 'post'));
        try {
            $port->post($journal->prepareStatementMovement($owner, $id, 'other-key'));
            self::fail('Duplicate posting accepted.');
        } catch (ValidationException) {
            self::assertSame(601, $journal->balance($owner, $asset->id)->minor);
            $this->assertDatabaseCount('ledger_postings', 2);
            $this->assertDatabaseCount('ledger_posting_sources', 1);
        }
    }

    public function test_database_rejects_standalone_posting_without_canonical_source(): void
    {
        $owner = User::factory()->create();
        [$asset, $id] = $this->stage($owner, 'card_payment', false);
        $row = (array) DB::table('ledger_postings')->where('asset_id', $asset->id)->first();
        $row['id'] = (string) \Illuminate\Support\Str::uuid();
        $row['operation_key'] = 'forged';
        $row['kind'] = 'withdrawal';
        $row['delta_minor'] = -109;
        $row['booked_on'] = $row['effective_on'] = '2024-01-12';
        $row['provenance'] = 'p2_standalone';
        $row['canonical_movement_id'] = $id;
        $row['source_kind'] = 'card_payment';
        try {
            DB::transaction(function () use ($row): void {
                DB::table('ledger_postings')->insert($row);
                DB::statement('SET CONSTRAINTS ledger_canonical_sources_required IMMEDIATE');
            });
            self::fail('Missing canonical source accepted.');
        } catch (\Illuminate\Database\QueryException $error) {
            self::assertSame('23514', $error->errorInfo[0]);
        }
        $this->assertDatabaseCount('ledger_postings', 1);
    }

    public function test_documented_debit_requires_explicit_acceptance_and_retains_source_basis(): void
    {
        $owner = User::factory()->create();
        [$asset, $id] = $this->stage($owner, 'card_payment', false);
        $journal = app(LedgerJournal::class);
        $request = $journal->prepareStatementMovement($owner, $id, 'post');
        $posting = app(FinancialPostingPort::class)->post($request);
        $r = app(EconomicClassificationRegistry::class);
        $flow = app(CashFlowClassificationService::class);
        $range = new DateRange('2024-01-01', '2024-01-31');
        $draft = $r->draft($owner, $posting->postingId, 0, 'draft', 'expense', 'Synthetic draft');
        self::assertSame($request->payloadDigest, $draft['evidence_digest']);
        self::assertNull($r->current($owner, $posting->postingId)['accepted']);
        self::assertSame(['card_payment_observed'], array_keys($flow->forAccount($owner, $asset->id, $range)['denominations'][0]['buckets']));
        $accepted = $r->acceptDraft($owner, $posting->postingId, 1, 'accept', $draft['id'], 'Synthetic acceptance');
        self::assertSame($request->payloadDigest, $accepted['evidence_digest']);
        $observed = $flow->forAccount($owner, $asset->id, $range);
        self::assertSame('-109', $observed['denominations'][0]['buckets']['accepted_documentary_cash_expense']['net_minor']);
        self::assertNull($observed['complete_external_totals']);
        $r->manual($owner, $posting->postingId, 2, 'override', 'unclassified', 'Synthetic override');
        self::assertSame(['documentary_cash_unclassified'], array_keys($flow->forAccount($owner, $asset->id, $range)['denominations'][0]['buckets']));
        self::assertSame(601, $journal->balance($owner, $asset->id)->minor);
        $this->assertDatabaseCount('ledger_postings', 2);
        $this->assertDatabaseCount('ledger_classification_revisions', 3);
    }

    public function test_stale_documentary_classification_becomes_inactive_without_rewriting_history(): void
    {
        $owner = User::factory()->create();
        [$asset, $id] = $this->stage($owner, 'tax', false);
        $journal = app(LedgerJournal::class);
        $posting = app(FinancialPostingPort::class)->post($journal->prepareStatementMovement($owner, $id, 'post'));
        $r = app(EconomicClassificationRegistry::class);
        $decision = $r->manual($owner, $posting->postingId, 0, 'manual', 'expense', 'Synthetic declaration');
        $document = DB::table('statement_import_rows as r')->join('statement_imports as i', 'i.id', '=', 'r.statement_import_id')
            ->where('r.id', $id)->value('i.financial_document_id');
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        $current = $r->current($owner, $posting->postingId);
        self::assertFalse($current['active']);
        self::assertSame($decision['id'], $current['accepted']['id']);
        self::assertTrue($r->manual($owner, $posting->postingId, 0, 'manual', 'expense', 'Synthetic declaration')['replayed']);
        $flow = app(CashFlowClassificationService::class)->forAccount($owner, $asset->id, new DateRange('2024-01-01', '2024-01-31'));
        self::assertSame(['review_required_posted'], array_keys($flow['denominations'][0]['buckets']));
        self::assertNull($flow['complete_external_totals']);
        try {
            $r->manual($owner, $posting->postingId, 1, 'later', 'unclassified', 'Synthetic revision');
            self::fail('Stale evidence accepted.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('ledger_classification_revisions', 1);
        }
    }

    public function test_documentary_refund_cannot_be_classified_as_income(): void
    {
        $owner = User::factory()->create();
        [$asset, $id] = $this->stage($owner, 'refund', true);
        $journal = app(LedgerJournal::class);
        $posting = app(FinancialPostingPort::class)->post($journal->prepareStatementMovement($owner, $id, 'post'));
        try {
            app(EconomicClassificationRegistry::class)->manual($owner, $posting->postingId, 0, 'income', 'income', 'Synthetic invalid classification');
            self::fail('Refund treated as ordinary income.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('ledger_classification_revisions', 0);
        }
        $flow = app(CashFlowClassificationService::class)->forAccount($owner, $asset->id, new DateRange('2024-01-01', '2024-01-31'));
        self::assertSame(['refund_unallocated'], array_keys($flow['denominations'][0]['buckets']));
        self::assertNull($flow['complete_external_totals']);
    }
}
