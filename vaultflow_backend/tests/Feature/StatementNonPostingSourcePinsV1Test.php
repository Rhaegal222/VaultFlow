<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\DocumentExtraction;
use App\Models\DocumentReview;
use App\Models\FinancialDocument;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\StatementImportApplication;
use App\Services\Reconciliation\StatementNonPostingSourcePinsV1;
use App\Services\Reconciliation\StatementRevisionReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

final class StatementNonPostingSourcePinsV1Test extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic source pin account', 'type' => 'LIQUIDITY']);
        $text = "BancoPosta\nEstratto conto\nPeriodo: 01/08/2042 - 31/08/2042\nValuta: EUR\nSaldo iniziale: 8,71\nSaldo finale: 6,34\nTotale entrate: 0,00\nTotale uscite: 2,37\n09/08/2042|09/08/2042|Synthetic movement|2,37|";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('source-pins.txt', $text));
        $import = app(StatementImportApplication::class);
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $previous = $import->import($owner, $doc->id, 1, $asset->id);
        DB::table('financial_documents')->where('id', $doc->id)->update(['status' => 'pending']);
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 2, 'confirm');
        $current = $import->import($owner, $doc->id, 2, $asset->id);
        $old = DB::table('statement_import_rows')->where('statement_import_id', $previous->id)->value('id');
        $new = DB::table('statement_import_rows')->where('statement_import_id', $current->id)->value('id');
        $review = app(StatementRevisionReview::class);
        // Explicit unmatched partition, not proof of a new economic event.
        $review->record($owner, $current->id, $previous->id, [$new => null], [$old], 'Synthetic unresolved difference');
        $scope = $review->consumptionScope($owner, $current->id);
        self::assertNotNull($scope);
        $args = [$owner, (string) Str::uuid(), $current->id, $scope['current_extraction_id'],
            $scope['review_id'], 2, $scope['graph_fingerprint'], str_repeat('a', 64), [
                ['row_id' => $new, 'code' => 'new_event', 'reason' => 'Synthetic proposed event'],
                ['row_id' => $old, 'code' => 'retired_unconsumed', 'reason' => 'Synthetic proposed retirement'],
            ]];
        return [$args, $doc->id];
    }


    public function test_real_confirmed_document_pins_are_reconstructed_without_classification(): void
    {
        [$args, $documentId] = $this->fixture();
        [$owner, , $importId, $extractionId, $revisionReviewId, $revision, $fingerprint] = $args;
        $reader = new StatementNonPostingSourcePinsV1();
        $pins = $reader->inspect($owner, $importId, $extractionId, $fingerprint);
        $document = FinancialDocument::findOrFail($documentId);
        $extraction = DocumentExtraction::findOrFail($extractionId);
        $review = DocumentReview::query()->where('document_extraction_id', $extractionId)->firstOrFail();
        $expectedExtraction = hash('sha256', json_encode([1, 'd29c_extraction_payload', (int) $owner->id,
            $documentId, hash('sha256', base64_decode($document->encrypted_content, true)),
            $extractionId, $revision, $extraction->parser_id, $extraction->parser_version, $extraction->payload],
            JSON_THROW_ON_ERROR));
        $expectedReview = hash('sha256', json_encode([1, 'd29c_document_review', (int) $owner->id,
            $documentId, $extractionId, $expectedExtraction, $review->id, 'confirm', $review->corrections],
            JSON_THROW_ON_ERROR));
        self::assertSame($expectedExtraction, $pins['extraction_payload_digest']);
        self::assertSame($expectedReview, $pins['document_review_digest']);
        self::assertSame(DB::table('statement_imports')->where('id', $importId)->value('payload_digest'), $pins['import_payload_digest']);
        self::assertSame(DB::table('statement_revision_reviews')->where('id', $revisionReviewId)->value('payload_digest'), $pins['revision_review_digest']);
        self::assertSame($pins, $reader->inspect($owner, $importId, $extractionId, $fingerprint));
        foreach (['source_item_digest', 'reviewer_id', 'classification_basis'] as $unknown) {
            self::assertNull($pins[$unknown]);
        }
        foreach (['classification_authority', 'activation_authority', 'posting_authority'] as $flag) {
            self::assertFalse($pins[$flag]);
        }
        $this->assertDatabaseCount('statement_revision_activation_intents', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_stale_graph_foreign_owner_and_unconfirmed_revision_are_rejected(): void
    {
        [$args, $documentId] = $this->fixture();
        [$owner, , $importId, $extractionId, , , $fingerprint] = $args;
        $reader = new StatementNonPostingSourcePinsV1();
        $foreign = User::factory()->create();
        foreach ([
            fn () => $reader->inspect($owner, $importId, $extractionId, str_repeat('f', 64)),
            fn () => $reader->inspect($owner, $importId, (string) Str::uuid(), $fingerprint),
        ] as $invalid) {
            $this->reject($invalid);
        }
        try {
            $reader->inspect($foreign, $importId, $extractionId, $fingerprint);
            self::fail('Foreign owner could inspect document pins.');
        } catch (NotFoundHttpException $error) {
            self::assertSame(404, $error->getStatusCode());
        }
        DB::table('financial_documents')->where('id', $documentId)->update(['status' => 'pending']);
        $this->reject(fn () => $reader->inspect($owner, $importId, $extractionId, $fingerprint));
        $this->assertDatabaseCount('statement_revision_activation_intents', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    private function reject(\Closure $operation): void
    {
        try {
            $operation();
            self::fail('Unverified document pins returned.');
        } catch (ValidationException) {
            self::assertTrue(true);
        }
    }
}
