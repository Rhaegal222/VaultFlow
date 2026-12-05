<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class DocumentReviewWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function intake(User $owner, string $text): string
    {
        return app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('example.txt', $text))->id;
    }

    public function test_medical_evidence_can_be_reviewed_without_financial_posting(): void
    {
        $owner = User::factory()->create();
        $id = $this->intake($owner, "Certificato medico\nInizio malattia: 01/02/2032\nPrognosi fino al: 03/02/2032");
        $doc = app(DocumentProcessingService::class)->process($owner, $id);
        $this->assertSame('requires_review', $doc->status);
        $review = app(DocumentReviewService::class);
        $this->assertSame('2032-02-01', $review->evidence($owner, $id, 1)->payload['fields']['absence_start']);
        $this->assertSame('validated', $review->decide($owner, $id, 1, 'confirm')->status);
        $this->assertDatabaseCount('payslips', 0);
    }

    public function test_unknown_evidence_cannot_be_confirmed_and_reprocessing_keeps_history(): void
    {
        $owner = User::factory()->create();
        $id = $this->intake($owner, 'Synthetic unknown document');
        $processor = app(DocumentProcessingService::class);
        $review = app(DocumentReviewService::class);
        $processor->process($owner, $id);
        try {
            $review->decide($owner, $id, 1, 'confirm');
            $this->fail('Unknown evidence was confirmed.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('document_reviews', 0);
        }
        $processor->process($owner, $id);
        $this->assertDatabaseCount('document_extractions', 2);
        $this->expectException(ValidationException::class);
        $review->decide($owner, $id, 1, 'reject');
    }

    public function test_other_owner_cannot_read_evidence(): void
    {
        $owner = User::factory()->create();
        $id = $this->intake($owner, 'Synthetic private note');
        app(DocumentProcessingService::class)->process($owner, $id);
        $this->expectException(ModelNotFoundException::class);
        app(DocumentReviewService::class)->evidence(User::factory()->create(), $id, 1);
    }
}
