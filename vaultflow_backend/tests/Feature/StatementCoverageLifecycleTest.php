<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\Documents\DocumentParser;
use App\Data\Documents\DocumentParseResult;
use App\Data\Documents\PdfExtraction;
use App\Data\Reconciliation\DateRange;
use App\Enums\FinancialDocumentType;
use App\Models\Asset;
use App\Models\FinancialDocument;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentLifecycleService;
use App\Services\Documents\DocumentParserRegistry;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Documents\DocumentTypeDetector;
use App\Services\Documents\PopplerPdfExtractor;
use App\Services\Reconciliation\CurrentStatementCoverage;
use App\Services\Reconciliation\RecordedStatementIntervals;
use App\Services\Reconciliation\StatementImportApplication;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

final class StatementCoverageLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function assertUnobserved(User $owner, Asset $account, DateRange $range): void
    {
        $current = (new CurrentStatementCoverage())->forAccount($owner, $account->id, $range);
        self::assertSame([], $current['source_revision_ids']);
        self::assertSame('unobserved', $current['source']['status']);
        self::assertSame('unobserved', $current['resolved_evidence']['status']);
        self::assertNull($current['posted']);
    }

    private function snapshot(string $table): array
    {
        return DB::table($table)->orderBy('id')->get()->map(static fn ($row) => (array) $row)->all();
    }

    public function test_failed_reprocessing_claim_does_not_restore_stale_source_or_qualify_retained_history(): void
    {
        $owner = User::factory()->create();
        $account = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic lifecycle account', 'type' => 'LIQUIDITY']);
        $range = new DateRange('2046-06-01', '2046-06-30');
        $text = "BancoPosta\nEstratto conto\nPeriodo: 01/06/2046 - 30/06/2046\nValuta: EUR\nSaldo iniziale: 9,40\nSaldo finale: 7,10\nTotale entrate: 0,00\nTotale uscite: 2,30\n10/06/2046|10/06/2046|Synthetic revision lifecycle|2,30|";
        $processing = app(DocumentProcessingService::class);
        $reviewer = app(DocumentReviewService::class);
        $imports = app(StatementImportApplication::class);
        $inventory = new RecordedStatementIntervals();
        $firstCutoff = '2047-07-01T10:00:00Z';
        $this->travelTo(CarbonImmutable::parse($firstCutoff));
        try {
            $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('synthetic-lifecycle.txt', $text));
            $processing->process($owner, $doc->id);
            $reviewer->decide($owner, $doc->id, 1, 'confirm');
            $old = $imports->import($owner, $doc->id, 1, $account->id);
            $original = $this->snapshot('statement_imports');
            $originalRows = $this->snapshot('statement_import_rows');
            $originalReviews = $this->snapshot('document_reviews');
            $baseline = $inventory->forAccount($owner, $account->id, $range, $firstCutoff);
            self::assertSame([$old->id], $baseline['recorded_import_ids']);
            self::assertSame('complete', (new CurrentStatementCoverage())->forAccount($owner, $account->id, $range)['resolved_evidence']['status']);

            // No current public command is proven to transition validated to
            // pending. The processing service itself rejects a validated input.
            try {
                $processing->process($owner, $doc->id);
                self::fail('Validated document must not be processed directly.');
            } catch (ValidationException $error) {
                self::assertSame(['status'], array_keys($error->errors()));
            }
            self::assertSame(1, (int) FinancialDocument::findOrFail($doc->id)->revision);

            $this->travelTo(CarbonImmutable::parse('2047-07-02T10:00:00Z'));
            // Explicit test-only prerequisite, NOT an authorized lifecycle API.
            DB::transaction(function () use ($doc): void {
                DB::table('financial_documents')->where('id', $doc->id)->update([
                    'status' => 'pending', 'validation_status' => 'unvalidated',
                ]);
                DocumentLifecycleService::record($doc->id, \App\Enums\DocumentStatus::Validated, \App\Enums\DocumentStatus::Pending);
            });
            $this->assertUnobserved($owner, $account, $range);

            // A test-only parser captures the actual processing claim, after
            // revision increment and before extraction creation, then fails.
            $observed = null;
            $probe = function () use ($owner, $account, $range, $doc, $inventory, $firstCutoff, &$observed): void {
                $state = FinancialDocument::findOrFail($doc->id);
                $observed = [
                    'status' => $state->status, 'validation' => $state->validation_status, 'revision' => (int) $state->revision,
                    'extractions' => DB::table('document_extractions')->where('financial_document_id', $doc->id)->pluck('revision')->all(),
                    'coverage' => (new CurrentStatementCoverage())->forAccount($owner, $account->id, $range),
                    'inventory' => $inventory->forAccount($owner, $account->id, $range, $firstCutoff),
                ];
            };
            $parser = new class($probe) implements DocumentParser {
                public function __construct(private \Closure $probe) {}
                public function id(): string { return 'synthetic_failure'; }
                public function version(): string { return '1'; }
                public function type(): FinancialDocumentType { return FinancialDocumentType::BankStatement; }
                public function supports(PdfExtraction $document): bool { return true; }
                public function parse(PdfExtraction $document): DocumentParseResult
                {
                    ($this->probe)();
                    throw new RuntimeException('Synthetic parser failure.');
                }
            };
            $faulted = new DocumentProcessingService(app(PopplerPdfExtractor::class), app(DocumentTypeDetector::class), new DocumentParserRegistry([$parser]));
            try {
                $faulted->process($owner, $doc->id);
                self::fail('Expected synthetic parser failure.');
            } catch (RuntimeException $error) {
                self::assertSame('Document processing failed; manual review required.', $error->getMessage());
            }
            self::assertNotNull($observed);
            self::assertSame('processing', $observed['status']);
            self::assertSame('unvalidated', $observed['validation']);
            self::assertSame(2, $observed['revision']);
            self::assertSame([1], array_map('intval', $observed['extractions']));
            self::assertSame('unobserved', $observed['coverage']['source']['status']);
            self::assertSame('unobserved', $observed['coverage']['resolved_evidence']['status']);
            self::assertEquals($baseline, $observed['inventory']);
            $failed = FinancialDocument::findOrFail($doc->id);
            self::assertSame('failed', $failed->status);
            self::assertSame(2, (int) $failed->revision);
            self::assertSame('unvalidated', $failed->validation_status);
            self::assertDatabaseMissing('document_extractions', ['financial_document_id' => $doc->id, 'revision' => 2]);
            self::assertDatabaseHas('document_state_events', ['financial_document_id' => $doc->id, 'from_status' => 'processing', 'to_status' => 'failed']);
            $this->assertUnobserved($owner, $account, $range);
            self::assertEquals($baseline, $inventory->forAccount($owner, $account->id, $range, $firstCutoff));
            self::assertSame($original, $this->snapshot('statement_imports'));
            self::assertSame($originalRows, $this->snapshot('statement_import_rows'));
            self::assertSame($originalReviews, $this->snapshot('document_reviews'));

            // Explicit retry is real P1 behavior. Failed revision 2 has no
            // extraction; revision 3 still needs its own review and import.
            $this->travelTo(CarbonImmutable::parse('2047-07-03T10:00:00Z'));
            $next = $processing->process($owner, $doc->id);
            self::assertSame(3, (int) $next->revision);
            self::assertSame('requires_review', $next->status);
            $this->assertUnobserved($owner, $account, $range);
            try {
                $imports->import($owner, $doc->id, 1, $account->id);
                self::fail('Historical confirmed import must not gain current authority.');
            } catch (ValidationException $error) {
                self::assertSame(['statement'], array_keys($error->errors()));
            }
            $reviewer->decide($owner, $doc->id, 3, 'confirm');
            $this->assertUnobserved($owner, $account, $range);
            $new = $imports->import($owner, $doc->id, 3, $account->id);
            self::assertNotSame($old->id, $new->id);
            $current = (new CurrentStatementCoverage())->forAccount($owner, $account->id, $range);
            self::assertSame('complete', $current['source']['status']);
            self::assertSame('unobserved', $current['resolved_evidence']['status']);
            self::assertSame('complete', $current['review_required']['status']);
            self::assertNull($current['posted']);
            self::assertEquals($baseline, $inventory->forAccount($owner, $account->id, $range, $firstCutoff));
            $retained = $inventory->forAccount($owner, $account->id, $range, '2047-07-03T10:00:00Z');
            $ids = [$old->id, $new->id];
            sort($ids, SORT_STRING);
            self::assertSame($ids, $retained['recorded_import_ids']);
            foreach (['source_validity_as_of', 'source_coverage_as_of', 'resolved_coverage_as_of', 'posted_coverage_as_of'] as $axis) {
                self::assertNull($retained[$axis]);
            }
            self::assertSame($original[0], (array) DB::table('statement_imports')->where('id', $old->id)->first());
            self::assertSame($originalRows[0], (array) DB::table('statement_import_rows')->where('id', $originalRows[0]['id'])->first());
            self::assertSame($originalReviews[0], (array) DB::table('document_reviews')->where('id', $originalReviews[0]['id'])->first());
            self::assertDatabaseCount('statement_imports', 2);
            self::assertDatabaseCount('document_extractions', 2);
            self::assertDatabaseCount('document_reviews', 2);
            self::assertDatabaseCount('transactions', 0);
            self::assertDatabaseCount('ledger_postings', 0);
        } finally {
            $this->travelBack();
        }
    }
}
