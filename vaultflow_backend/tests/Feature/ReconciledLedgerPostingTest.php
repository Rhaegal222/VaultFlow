<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\Reconciliation\FinancialPostingPort;
use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Data\Reconciliation\PostingRequest;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\LedgerJournal;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\StatementImportApplication;
use App\Services\Reconciliation\StatementOverlapReview;
use App\Services\Reconciliation\StagedTransferReconciliation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ReconciledLedgerPostingTest extends TestCase
{
    use RefreshDatabase;

    private function stage(User $owner, Asset $asset, bool $credit, string $end = '31/03/2024', string $date = '12/02/2024'): array
    {
        $closing = $credit ? '8,19' : '6,01';
        $income = $credit ? '1,09' : '0,00';
        $expense = $credit ? '0,00' : '1,09';
        $row = $credit ? '|1,09' : '1,09|';
        $text = "BancoPosta\nEstratto conto\nPeriodo: 01/01/2024 - $end\nValuta: EUR\nSaldo iniziale: 7,10\nSaldo finale: $closing\nTotale entrate: $income\nTotale uscite: $expense\n$date|$date|Synthetic transfer|$row";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('transfer.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $receipt = app(StatementImportApplication::class)->import($owner, $doc->id, 1, $asset->id);
        return [DB::table('statement_import_rows')->where('statement_import_id', $receipt->id)->value('id'), $doc->id, $receipt->id];
    }

    private function setupPair(string $creditDate = '12/02/2024'): array
    {
        $owner = User::factory()->create();
        $a = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic source', 'type' => 'LIQUIDITY']);
        $b = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic destination', 'type' => 'LIQUIDITY']);
        $journal = app(LedgerJournal::class);
        $journal->post($owner, new ManualLedgerCommand('open-a', LedgerOperation::Opening, $a->id, new MinorAmount(710, 'EUR', 2), '2024-01-01'));
        $journal->post($owner, new ManualLedgerCommand('open-b', LedgerOperation::Opening, $b->id, new MinorAmount(710, 'EUR', 2), '2024-01-01'));
        [$out, $doc] = $this->stage($owner, $a, false);
        [$in] = $this->stage($owner, $b, true, date: $creditDate);
        $pair = (new StagedTransferReconciliation())->confirmExact($owner, $out, $in);

        return [$owner, $a, $b, $out, $in, $doc, $pair['id']];
    }

    public function test_confirmed_document_pair_posts_once_with_all_source_aliases(): void
    {
        [$owner, $a, $b, $out, $in, , $pair] = $this->setupPair();
        [$alias, , $import] = $this->stage($owner, $a, false, '30/04/2024');
        (new StatementOverlapReview())->review($owner, $import, [$alias => $out], 'Synthetic reviewed duplicate');
        $journal = app(LedgerJournal::class);
        $port = app(FinancialPostingPort::class);
        $request = $journal->prepareReconciledTransfer($owner, $out, 'post-pair');
        $receipt = $port->post($request);
        self::assertFalse($receipt->replayed);
        self::assertSame(601, $journal->balance($owner, $a->id)->minor);
        self::assertSame(819, $journal->balance($owner, $b->id)->minor);
        $this->assertDatabaseHas('ledger_postings', ['id' => $receipt->postingId, 'reconciliation_id' => $pair, 'provenance' => 'p2_reconciled']);
        $this->assertDatabaseCount('ledger_posting_sources', 3);
        $this->assertDatabaseHas('ledger_posting_sources', ['source_row_id' => $alias, 'canonical_row_id' => $out, 'posting_id' => $receipt->postingId]);
        self::assertTrue($port->post($request)->replayed);
        self::assertSame($receipt->postingId, $port->post($request)->postingId);
        foreach ([
            fn () => $port->post($journal->prepareReconciledTransfer($owner, $in, 'other-key')),
            fn () => $journal->prepareReconciledTransfer($owner, $alias, 'alias-key'),
            fn () => $journal->reverse($owner, $receipt->postingId, 'reverse', '2024-02-13', 'Synthetic correction'),
        ] as $invalid) {
            try {
                $invalid();
                self::fail('Expected restricted command.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('ledger_postings', 3);
            }
        }
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_digest_revision_and_foreign_owner_cannot_post(): void
    {
        [$owner, , , $out] = $this->setupPair();
        $journal = app(LedgerJournal::class);
        $port = app(FinancialPostingPort::class);
        $request = $journal->prepareReconciledTransfer($owner, $out, 'post-pair');
        $foreign = User::factory()->create();
        foreach ([
            new PostingRequest($owner->id, $out, $request->expectedRevisionId, 'post-pair', str_repeat('0', 64)),
            new PostingRequest($owner->id, $out, (string) \Illuminate\Support\Str::uuid(), 'post-pair', $request->payloadDigest),
            new PostingRequest($foreign->id, $out, $request->expectedRevisionId, 'post-pair', $request->payloadDigest),
        ] as $invalid) {
            try {
                $port->post($invalid);
                self::fail('Expected stale or foreign command rejection.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('ledger_postings', 2);
                $this->assertDatabaseCount('ledger_posting_sources', 0);
            }
        }
    }

    public function test_replay_revalidates_current_document_and_pair(): void
    {
        [$owner, , , $out, , $doc] = $this->setupPair();
        $journal = app(LedgerJournal::class);
        $port = app(FinancialPostingPort::class);
        $request = $journal->prepareReconciledTransfer($owner, $out, 'post-pair');
        $port->post($request);
        DB::table('financial_documents')->where('id', $doc)->update(['status' => 'pending']);
        $this->expectException(ValidationException::class);
        $port->post($request);
    }

    public function test_different_booking_dates_require_review(): void
    {
        [$owner, , , $out] = $this->setupPair('13/02/2024');
        $this->expectException(ValidationException::class);
        app(LedgerJournal::class)->prepareReconciledTransfer($owner, $out, 'post-pair');
    }
}
