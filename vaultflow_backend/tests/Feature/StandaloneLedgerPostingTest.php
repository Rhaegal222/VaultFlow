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

    public function test_v2_real_unmatched_revision_accepts_only_unreserved_or_exact_corrected_retirement(): void
    {
        foreach ([false, true] as $consumed) {
            $owner = User::factory()->create();
            [$asset, $old] = $this->stage($owner, 'card_payment', false);
            $journal = app(LedgerJournal::class);
            $original = $consumed ? app(FinancialPostingPort::class)->post(
                $journal->prepareStatementMovement($owner, $old, 'original-v2')) : null;
            // Force validation of the complete posting/source pair now, then
            // restore the initially deferred mode for the next synthetic case.
            DB::statement('SET CONSTRAINTS ledger_canonical_sources_required IMMEDIATE');
            DB::statement('SET CONSTRAINTS ledger_canonical_sources_required DEFERRED');
            $first = DB::table('statement_import_rows')->where('id', $old)->value('statement_import_id');
            $doc = DB::table('statement_imports')->where('id', $first)->value('financial_document_id');
            $next = $this->changedBookingRevision($owner, $doc, $asset);
            $new = DB::table('statement_import_rows')->where('statement_import_id', $next)->value('id');
            $producer = app(\App\Services\Reconciliation\StatementRevisionReview::class);
            $producer->record($owner, $next, $first, [$new => null], [$old], 'Synthetic changed booking evidence');
            $scope = $producer->consumptionScope($owner, $next);
            self::assertNotNull($scope);
            $reader = app(\App\Services\Accounting\HeldRevisionConsumption::class);
            $validator = app(\App\Services\Accounting\HeldRevisionDispositionValidation::class);
            $state = fn () => $reader->inspectVerified($owner, $next, $scope['current_extraction_id'], $scope['graph_fingerprint']);
            $command = fn (array $dispositions, string $pin) => ['version' => 2, 'current_import_id' => $next,
                'extraction_id' => $scope['current_extraction_id'], 'review_id' => $scope['review_id'],
                'revision' => 2, 'graph_fingerprint' => $scope['graph_fingerprint'],
                'accounting_state_digest_v1' => $pin, 'dispositions' => $dispositions];
            $validate = fn (array $request) => $producer->withVerifiedConsumptionScope($owner, $next,
                $scope['current_extraction_id'], $scope['graph_fingerprint'],
                fn (array $locked) => $validator->inspectLocked($owner, $locked, $request));
            $newItem = ['row_id' => $new, 'code' => 'new_event', 'reason' => 'Synthetic explicit new event', 'proof' => null];
            $oldItem = ['row_id' => $old, 'code' => 'retired_unconsumed', 'reason' => 'Synthetic retirement', 'proof' => null];
            $before = $state();
            $initialCount = DB::table('ledger_postings')->where('user_id', $owner->id)->count();
            if ($consumed) {
                $this->rejectV2(fn () => $validate($command([$newItem, $oldItem], $before['accounting_state_digest'])));
                $correction = $journal->reverseInvalidated($owner, $original->postingId, 'correct-v2',
                    '2024-02-01', 'Synthetic correction');
                $after = $state();
                $proof = ['source_row_id' => $old, 'canonical_row_id' => $old,
                    'original_posting_id' => $original->postingId, 'correction_id' => $correction->postingId];
                $oldItem = array_replace($oldItem, ['code' => 'corrected_consumed', 'proof' => $proof]);
                $this->rejectV2(fn () => $validate($command([$newItem, $oldItem], $before['accounting_state_digest'])));
                $this->rejectV2(fn () => $validate($command([$newItem, array_replace($oldItem,
                    ['proof' => array_replace($proof, ['correction_id' => (string) \Illuminate\Support\Str::uuid()])])],
                    $after['accounting_state_digest'])));
                self::assertSame($after['correction_evidence'], $validate($command([$newItem, $oldItem], $after['accounting_state_digest'])));
                self::assertSame($initialCount + 1, DB::table('ledger_postings')->where('user_id', $owner->id)->count());
                self::assertSame(710, $journal->balance($owner, $asset->id)->minor);
            } else {
                $after = $before;
                self::assertSame([], $validate($command([$newItem, $oldItem], $after['accounting_state_digest'])));
                self::assertSame($initialCount, DB::table('ledger_postings')->where('user_id', $owner->id)->count());
            }
            $this->rejectV2(fn () => $validate($command([array_replace($newItem, ['code' => 'non_posting_evidence']), $oldItem],
                $after['accounting_state_digest'])));
            $this->rejectV2(fn () => $validate($command([$newItem], $after['accounting_state_digest'])));
            $this->assertDatabaseCount('transactions', 0);
            self::assertSame('requires_review', DB::table('statement_imports')->where('id', $next)->value('status'));
            $this->rejectV2(fn () => $journal->prepareStatementMovement($owner, $new, 'still-held'));
            if (! $consumed) {
                // A distinct document can have the same monetary signature
                // without an authenticated overlap/revision edge. It must
                // make new_event ambiguous even outside the historical graph.
                $text = "Trade Republic\nStatement\nPeriod: 2024-01-01 - 2024-01-31\nCurrency: EUR\nOpening balance: 7.10\nClosing balance: 6.01\nTotal credits: 0.00\nTotal debits: 1.09\n2024-01-13|card_payment|Synthetic independent document|-1.09|6.01||";
                $other = app(DocumentIngestionService::class)->ingest($owner,
                    UploadedFile::fake()->createWithContent('disconnected.txt', $text));
                app(DocumentProcessingService::class)->process($owner, $other->id);
                app(DocumentReviewService::class)->decide($owner, $other->id, 1, 'confirm');
                $disconnected = app(StatementImportApplication::class)->import($owner, $other->id, 1, $asset->id);
                $latest = $producer->consumptionScope($owner, $next);
                self::assertNotNull($latest);
                self::assertNotContains($disconnected->id, $latest['affected_import_ids']);
                self::assertSame($scope['graph_fingerprint'], $latest['graph_fingerprint']);
                self::assertSame($after['accounting_state_digest'], $state()['accounting_state_digest']);
                $this->rejectV2(fn () => $validate($command([$newItem, $oldItem], $after['accounting_state_digest'])));
                self::assertSame($initialCount, DB::table('ledger_postings')->where('user_id', $owner->id)->count());
                $this->assertDatabaseCount('transactions', 0);
            }
        }
    }

    private function changedBookingRevision(User $owner, string $document, Asset $asset): string
    {
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        // Synthetic parser correction of immutable original bytes; never edit
        // earlier extraction/import rows or replace the uploaded document.
        $parser = new \App\Services\Documents\TradeRepublicStatementParser();
        $corrected = $this->createMock(\App\Contracts\Documents\DocumentParser::class);
        $corrected->method('id')->willReturn($parser->id());
        $corrected->method('version')->willReturn($parser->version());
        $corrected->method('type')->willReturn($parser->type());
        $corrected->method('supports')->willReturn(true);
        $corrected->expects($this->once())->method('parse')->willReturnCallback(
            fn ($input) => $parser->parse(new \App\Data\Documents\PdfExtraction([
                str_replace('2024-01-12', '2024-01-13', $input->text()),
            ]))
        );
        $processing = new DocumentProcessingService(app(\App\Services\Documents\PopplerPdfExtractor::class),
            app(\App\Services\Documents\DocumentTypeDetector::class),
            new \App\Services\Documents\DocumentParserRegistry([$corrected]));
        $processing->process($owner, $document);
        app(DocumentReviewService::class)->decide($owner, $document, 2, 'confirm');
        return app(StatementImportApplication::class)->import($owner, $document, 2, $asset->id)->id;
    }

    private function rejectV2(\Closure $operation): void
    {
        try {
            $operation();
            self::fail('Unproven V2 disposition accepted.');
        } catch (ValidationException) {
            self::assertTrue(true);
        }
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

    public function test_reviewed_statement_revision_remains_held_after_explicit_ledger_correction(): void
    {
        $owner = User::factory()->create();
        [$asset, $oldRow] = $this->stage($owner, 'card_payment', false);
        $journal = app(LedgerJournal::class);
        $port = app(FinancialPostingPort::class);
        $request = $journal->prepareStatementMovement($owner, $oldRow, 'original');
        $original = $port->post($request);
        $verify = app(\App\Services\Accounting\AccountingPeriodVerificationService::class);
        $verify->closeVerifiedMonth($owner, $asset->id, '2024-01', 'jan', 'Synthetic verification');
        $historical = $verify->snapshot($owner, $asset->id, '2024-01');
        $first = DB::table('statement_import_rows')->where('id', $oldRow)->value('statement_import_id');
        $doc = DB::table('statement_imports')->where('id', $first)->value('financial_document_id');
        DB::statement('SET CONSTRAINTS ledger_canonical_sources_required IMMEDIATE');
        // Test-only transition to pending; real extraction, confirmation and import services.
        DB::table('financial_documents')->where('id', $doc)->update(['status' => 'pending']);
        app(DocumentProcessingService::class)->process($owner, $doc);
        app(DocumentReviewService::class)->decide($owner, $doc, 2, 'confirm');
        $next = app(StatementImportApplication::class)->import($owner, $doc, 2, $asset->id);
        self::assertSame('requires_review', $next->status);
        $newRow = DB::table('statement_import_rows')->where('statement_import_id', $next->id)->value('id');
        $status = app(\App\Services\Accounting\HeldStatementRevisionStatus::class);
        $before = $status->inspect($owner, $asset->id, $next->id);
        self::assertSame('awaiting_revision_review', $before['status']);
        self::assertFalse($before['previous_batch_posting_scope_known']);
        $review = (new \App\Services\Reconciliation\StatementRevisionReview())->record(
            $owner, $next->id, $first, [$newRow => $oldRow], [], 'Synthetic correspondence');
        $held = $status->inspect($owner, $asset->id, $next->id);
        self::assertSame('awaiting_authoritative_activation', $held['status']);
        self::assertSame($review['id'], $held['review_id']);
        self::assertSame($first, $held['previous_import_id']);
        self::assertSame([$original->postingId], $held['previous_batch_posting_ids']);
        self::assertTrue($held['previous_batch_posting_scope_known']);
        self::assertFalse($held['identity_promoted']);
        self::assertFalse($held['posting_authority']);
        self::assertFalse($held['replacement_authority']);
        $consumption = app(\App\Services\Accounting\HeldRevisionConsumption::class);
        $extraction = DB::table('statement_imports')->where('id', $next->id)->value('document_extraction_id');
        $unknown = $consumption->inspect($owner, $asset->id, $next->id, $extraction, null);
        self::assertSame('unknown', $unknown['scope_status']);
        self::assertNull($unknown['consumed_sources']);
        $empty = $consumption->inspect($owner, $asset->id, $next->id, $extraction, [$newRow]);
        self::assertSame('no_matches_in_supplied_scope', $empty['scope_status']);
        self::assertSame('unknown', $empty['graph_completeness']);
        $matched = $consumption->inspect($owner, $asset->id, $next->id, $extraction, [$newRow, $oldRow]);
        self::assertSame('matches_in_supplied_scope', $matched['scope_status']);
        self::assertSame([[
            'source_row_id' => $oldRow, 'canonical_row_id' => $oldRow,
            'original_posting_id' => $original->postingId, 'correction_id' => null,
        ]], $matched['consumed_sources']);
        self::assertSame($matched, $consumption->inspect($owner, $asset->id, $next->id, $extraction, [$oldRow, $newRow]));
        self::assertFalse($matched['posting_authority']);
        self::assertFalse($matched['replacement_authority']);
        self::assertFalse($matched['identity_promoted']);
        foreach ([
            fn () => $consumption->inspect($owner, $asset->id, $next->id, (string) \Illuminate\Support\Str::uuid(), [$oldRow]),
            fn () => $consumption->inspect($owner, $asset->id, $next->id, $extraction, [$oldRow, $oldRow]),
            fn () => $consumption->inspect($owner, $asset->id, $next->id, $extraction, [(string) \Illuminate\Support\Str::uuid()]),
            fn () => $consumption->inspect($owner, $asset->id, $next->id, $extraction, [$oldRow, []]),
        ] as $invalidScope) {
            try {
                $invalidScope();
                self::fail('Invalid consumption scope accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('ledger_postings', 2);
            }
        }
        self::assertSame('requires_correction', $journal->correctionStatus($owner, $original->postingId)['status']);
        foreach ([
            fn () => $port->post($request),
            fn () => $journal->prepareStatementMovement($owner, $newRow, 'before-correction'),
            fn () => $journal->reverseInvalidated($owner, $original->postingId, 'closed-correction', '2024-01-31', 'Synthetic correction'),
            fn () => $status->inspect($owner, $asset->id, $first),
        ] as $invalid) {
            try {
                $invalid();
                self::fail('Invalid revision operation accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('ledger_postings', 2);
            }
        }
        $correction = $journal->reverseInvalidated($owner, $original->postingId, 'correct', '2024-02-01', 'Synthetic correction');
        self::assertTrue($journal->reverseInvalidated($owner, $original->postingId, 'correct', '2024-02-01', 'Synthetic correction')->replayed);
        self::assertSame($correction->postingId, $journal->correctionStatus($owner, $original->postingId)['correction_id']);
        self::assertSame(601, $journal->balance($owner, $asset->id, '2024-01-31')->minor);
        self::assertSame(710, $journal->balance($owner, $asset->id, '2024-02-01')->minor);
        self::assertSame($historical, $verify->snapshot($owner, $asset->id, '2024-01'));
        self::assertSame('review_required', $verify->currentVerification($owner, $asset->id, '2024-01')['current_validity']);
        self::assertSame($held, $status->inspect($owner, $asset->id, $next->id));
        $corrected = $consumption->inspect($owner, $asset->id, $next->id, $extraction, [$oldRow, $newRow]);
        self::assertSame($matched['scope_digest'], $corrected['scope_digest']);
        self::assertSame($original->postingId, $corrected['consumed_sources'][0]['original_posting_id']);
        self::assertSame($correction->postingId, $corrected['consumed_sources'][0]['correction_id']);
        self::assertSame([[
            'original_posting_id' => $original->postingId, 'correction_id' => $correction->postingId,
            'basis' => 'source_invalidated', 'inverse_verified' => true,
            'source_membership' => 'all_posting_sources_in_scope', 'source_count' => 1,
            'covered_source_count' => 1, 'disposition_authority' => false,
        ]], $corrected['correction_evidence']);
        self::assertSame('unknown', $corrected['graph_completeness']);
        try {
            $journal->prepareStatementMovement($owner, $newRow, 'after-correction');
            self::fail('Correction silently promoted the replacement identity.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('ledger_postings', 3);
            $this->assertDatabaseCount('ledger_posting_sources', 1);
            $this->assertDatabaseCount('statement_revision_reviews', 1);
            $this->assertDatabaseCount('transactions', 0);
        }
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $status->inspect(User::factory()->create(), $asset->id, $next->id);
    }
}
