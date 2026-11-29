<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Reconciliation\DateRange;
use App\Models\Asset;
use App\Models\FinancialDocument;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\CanonicalStatementMovements;
use App\Services\Reconciliation\CurrentTransferDecision;
use App\Services\Reconciliation\ReviewedStatementBalances;
use App\Services\Reconciliation\StagedTransferReconciliation;
use App\Services\Reconciliation\StatementCompletenessService;
use App\Services\Reconciliation\StatementImportApplication;
use App\Services\Reconciliation\StatementOverlapReview;
use App\Services\Reconciliation\StatementRevisionReview;
use App\Services\Reconciliation\TransferDecisionEvidence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** C73 P2: insufficient evidence and corrected historical sources fail closed. */
final class P2ColdStartEvidenceBoundariesTest extends TestCase
{
    use RefreshDatabase;

    private function asset(User $owner, string $label): Asset
    {
        return Asset::create(['user_id' => $owner->id, 'name' => $label, 'type' => 'LIQUIDITY', 'balance' => '0.00']);
    }

    private function upload(User $owner, string $text): FinancialDocument
    {
        return app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('historical.txt', $text));
    }

    private function statement(bool $credit, string $closing): string
    {
        $opening = $credit ? '0,00' : '9,87';
        $income = $credit ? '9,87' : '0,00';
        $expense = $credit ? '0,00' : '9,87';
        $row = $credit ? '|9,87' : '9,87|';
        return "BancoPosta\nEstratto conto\nPeriodo: 01/09/2015 - 30/09/2015\nValuta: EUR\nSaldo iniziale: $opening\nSaldo finale: $closing\nTotale entrate: $income\nTotale uscite: $expense\n14/09/2015|14/09/2015|Synthetic historical movement|$row";
    }

    private function refuses(callable $action): void
    {
        try {
            $action();
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
            return;
        }
        $this->fail('Insufficient evidence was accepted.');
    }

    private function assertEmptyEvidence(User $owner, Asset $account): void
    {
        $this->assertSame([], (new CanonicalStatementMovements())->forOwner($owner)['movements']);
        $coverage = (new StatementCompletenessService())->evaluate($owner, new DateRange('2015-09-01', '2015-09-30'), [$account->id]);
        $this->assertSame('unobserved', $coverage['source_status']);
        $this->assertSame('unobserved', $coverage['resolved_status']);
        $this->assertNull($coverage['posted_status']);
        $this->assertSame([], (new ReviewedStatementBalances())->currentCandidates($owner, $account->id, '2015-09-30'));
        foreach (['statement_imports', 'statement_import_rows', 'statement_balance_observations',
            'staged_transfer_reconciliations', 'transactions'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertSame('0.00', $account->refresh()->balance);
    }

    public function test_unsupported_incomplete_and_unbalanced_documents_do_not_create_financial_evidence(): void
    {
        $this->assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        $owner = User::factory()->create();
        $account = $this->asset($owner, 'Synthetic account');
        $this->assertDatabaseCount('financial_documents', 0);
        $this->assertEmptyEvidence($owner, $account);
        $processor = app(DocumentProcessingService::class);
        $review = app(DocumentReviewService::class);
        $import = new StatementImportApplication();

        $unknownText = "Synthetic historical inventory\nBox A contains three empty envelopes.";
        $unknown = $this->upload($owner, $unknownText);
        $processed = $processor->process($owner, $unknown->id);
        $this->assertSame('requires_review', $processed->status);
        $this->assertSame('unclassified', $review->evidence($owner, $unknown->id, 1)->parser_id);
        $this->refuses(fn () => $review->decide($owner, $unknown->id, 1, 'confirm'));
        $this->refuses(fn () => $import->import($owner, $unknown->id, 1, $account->id));
        $this->assertSame($unknown->id, $this->upload($owner, $unknownText)->id);
        $review->decide($owner, $unknown->id, 1, 'reject');
        $this->assertEmptyEvidence($owner, $account);

        $missingText = str_replace("Saldo finale: 0,00\n", '', $this->statement(false, '0,00'));
        $missing = $this->upload($owner, $missingText);
        try {
            $processor->process($owner, $missing->id);
            $this->fail('Incomplete statement parsed successfully.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Document processing failed; manual review required.', $e->getMessage());
        }
        $this->assertSame('failed', $missing->refresh()->status);
        $this->refuses(fn () => $import->import($owner, $missing->id, 1, $account->id));
        $this->assertEmptyEvidence($owner, $account);

        $unbalanced = $this->upload($owner, $this->statement(false, '1,00'));
        $processor->process($owner, $unbalanced->id);
        $this->assertContains('closing_balance_mismatch', $review->evidence($owner, $unbalanced->id, 1)->payload['warnings']);
        $this->refuses(fn () => $review->decide($owner, $unbalanced->id, 1, 'confirm'));
        $this->refuses(fn () => $review->decide($owner, $unbalanced->id, 1, 'confirm', ['closingMinor' => 101]));
        $this->refuses(fn () => $import->import($owner, $unbalanced->id, 1, $account->id));
        $this->assertEmptyEvidence($owner, $account);

        $review->decide($owner, $unbalanced->id, 1, 'confirm', ['closingMinor' => 0]);
        $receipt = $import->import($owner, $unbalanced->id, 1, $account->id);
        $this->assertSame('staged', $receipt->status);
        $this->assertTrue($import->import($owner, $unbalanced->id, 1, $account->id)->replayed);
        $this->assertDatabaseHas('statement_import_rows', ['statement_import_id' => $receipt->id, 'amount_minor' => -987]);
        $this->assertDatabaseHas('statement_balance_observations', ['statement_import_id' => $receipt->id, 'closing_minor' => 0]);
        $this->assertSame(100, $review->evidence($owner, $unbalanced->id, 1)->payload['fields']['statement']['closingMinor']);
        $this->assertFalse((new ReviewedStatementBalances())->currentCandidates($owner, $account->id, '2015-09-30')[0]['qualified']);
        $this->assertDatabaseCount('financial_documents', 3);
        $this->assertDatabaseCount('statement_imports', 1);
        $this->assertDatabaseCount('statement_import_rows', 1);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_corrected_amount_after_reconciliation_remains_unresolved_and_preserves_original_snapshot(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner, 'Synthetic debit account');
        $b = $this->asset($owner, 'Synthetic credit account');
        $processor = app(DocumentProcessingService::class);
        $review = app(DocumentReviewService::class);
        $import = new StatementImportApplication();
        $projection = new CanonicalStatementMovements();
        $coverage = new StatementCompletenessService();
        $range = new DateRange('2015-09-01', '2015-09-30');
        $this->assertEmptyEvidence($owner, $a);
        $documents = [$this->upload($owner, $this->statement(false, '0,00')), $this->upload($owner, $this->statement(true, '9,87'))];
        $batches = $rows = [];
        foreach ($documents as $i => $doc) {
            $processor->process($owner, $doc->id);
            $review->decide($owner, $doc->id, 1, 'confirm');
            $batches[$i] = $import->import($owner, $doc->id, 1, [$a, $b][$i]->id);
            $rows[$i] = DB::table('statement_import_rows')->where('statement_import_id', $batches[$i]->id)->value('id');
        }
        $transfer = new StagedTransferReconciliation();
        $pair = $transfer->confirmExact($owner, $rows[0], $rows[1])['id'];
        $history = new TransferDecisionEvidence();
        $snapshot = $history->forDecision($owner, $pair);
        $current = new CurrentTransferDecision();
        $this->assertSame('reconciled', $current->forDecision($owner, $pair)['current_status']);
        $this->assertSame('complete', $coverage->evaluate($owner, $range, [$a->id, $b->id])['resolved_status']);

        // Existing P1 retry transition fixture, not a new lifecycle command.
        DB::table('financial_documents')->where('id', $documents[0]->id)->update(['status' => 'pending']);
        $processor->process($owner, $documents[0]->id);
        $review->decide($owner, $documents[0]->id, 2, 'reject');
        $this->refuses(fn () => $import->import($owner, $documents[0]->id, 1, $a->id));
        $this->refuses(fn () => $import->import($owner, $documents[0]->id, 2, $a->id));
        $this->assertArrayNotHasKey($rows[0], $projection->forOwner($owner)['movements']);
        $this->assertSame('requires_review', $current->forDecision($owner, $pair)['current_status']);
        $this->assertSame('partial', $coverage->evaluate($owner, $range, [$a->id, $b->id])['resolved_status']);
        $this->assertSame([], (new ReviewedStatementBalances())->currentCandidates($owner, $a->id, '2015-09-30'));

        DB::table('financial_documents')->where('id', $documents[0]->id)->update(['status' => 'pending']);
        $processor->process($owner, $documents[0]->id);
        $review->decide($owner, $documents[0]->id, 3, 'confirm', [
            'closingMinor' => 31, 'declaredDebitsMinor' => 956,
            'movements' => [['index' => 0, 'amountMinor' => -956]],
        ]);
        $replacement = $import->import($owner, $documents[0]->id, 3, $a->id);
        $this->assertSame('requires_review', $replacement->status);
        $this->assertSame($replacement->id, $import->import($owner, $documents[0]->id, 3, $a->id)->id);
        $new = DB::table('statement_import_rows')->where('statement_import_id', $replacement->id)->value('id');
        $this->assertDatabaseHas('statement_import_rows', ['id' => $rows[0], 'amount_minor' => -987]);
        $this->assertDatabaseHas('statement_import_rows', ['id' => $new, 'amount_minor' => -956]);

        $revision = new StatementRevisionReview();
        $this->refuses(fn () => $revision->record($owner, $replacement->id, $batches[0]->id, [$new => $rows[0]], [], 'Synthetic changed amount cannot alias'));
        $this->refuses(fn () => (new StatementOverlapReview())->review($owner, $replacement->id, [$new => null], 'Synthetic ordinary overlap bypass'));
        $receipt = $revision->record($owner, $replacement->id, $batches[0]->id, [$new => null], [$rows[0]], 'Synthetic proposed replacement');
        $this->assertFalse($receipt['identity_promoted']);
        $this->assertTrue($revision->record($owner, $replacement->id, $batches[0]->id, [$new => null], [$rows[0]], 'Synthetic proposed replacement')['replayed']);
        $after = $projection->forOwner($owner);
        $this->assertSame([$replacement->id], $after['unresolved_import_ids']);
        $this->assertSame([$rows[1]], array_keys($after['movements']));
        $state = $coverage->evaluate($owner, $range, [$a->id, $b->id]);
        $this->assertSame('complete', $state['source_status']);
        $this->assertSame('partial', $state['resolved_status']);
        $this->assertNull($state['posted_status']);
        $balance = (new ReviewedStatementBalances())->currentCandidates($owner, $a->id, '2015-09-30');
        $this->assertCount(1, $balance);
        $this->assertSame(31, $balance[0]['amount_minor']);
        $this->assertFalse($balance[0]['qualified']);
        $this->assertSame('requires_review', $current->forDecision($owner, $pair)['current_status']);
        $this->assertSame($snapshot, $history->forDecision($owner, $pair));
        $this->refuses(fn () => $transfer->confirmExact($owner, $new, $rows[1]));
        $this->assertDatabaseCount('statement_imports', 3);
        $this->assertDatabaseCount('statement_import_rows', 3);
        $this->assertDatabaseCount('statement_revision_reviews', 1);
        $this->assertDatabaseCount('staged_transfer_reconciliations', 1);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame('0.00', $a->refresh()->balance);
        $this->assertSame('0.00', $b->refresh()->balance);
    }
}
