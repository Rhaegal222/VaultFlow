<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\FinancialDocument;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class DocumentRetryLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_three_failed_attempts_exhaust_document_budget(): void
    {
        $owner = User::factory()->create();
        $document = app(DocumentIngestionService::class)->ingest($owner,
            UploadedFile::fake()->createWithContent('broken.pdf', "%PDF-1.7\nInvalid synthetic PDF"));
        $service = app(DocumentProcessingService::class);
        for ($i = 1; $i <= 3; $i++) {
            try {
                $service->process($owner, $document->id);
                $this->fail('Invalid PDF processed.');
            } catch (\RuntimeException) {
                $this->assertSame('failed', $document->refresh()->status);
                $this->assertSame($i, (int) $document->revision);
            }
        }
        try {
            $service->process($owner, $document->id);
            $this->fail('Failure budget bypassed.');
        } catch (ValidationException) {
            $this->assertSame(3, (int) $document->refresh()->revision);
            $this->assertDatabaseCount('document_extractions', 0);
            $this->assertDatabaseCount('transactions', 0);
        }
    }
}
