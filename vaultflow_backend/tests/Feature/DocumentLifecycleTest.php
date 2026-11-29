<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentLifecycleService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DocumentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_transition_is_audited_and_stale_state_is_rejected(): void
    {
        $owner = User::factory()->create();
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('test.txt', 'Synthetic lifecycle example'));
        $service = app(DocumentLifecycleService::class);
        $updated = $service->transition($owner, $doc->id, DocumentStatus::Received, DocumentStatus::Pending);
        $this->assertSame('pending', $updated->status);
        $this->assertDatabaseHas('document_state_events', [
            'financial_document_id' => $doc->id, 'from_status' => 'received', 'to_status' => 'pending',
        ]);
        $this->expectException(ValidationException::class);
        $service->transition($owner, $doc->id, DocumentStatus::Received, DocumentStatus::Pending);
    }

    public function test_cross_owner_transition_is_rejected(): void
    {
        $owner = User::factory()->create();
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('test.txt', 'Synthetic isolation example'));
        $this->expectException(ModelNotFoundException::class);
        app(DocumentLifecycleService::class)->transition(User::factory()->create(), $doc->id, DocumentStatus::Received, DocumentStatus::Pending);
    }

    public function test_unverified_document_cannot_be_validated_by_processing_service(): void
    {
        $owner = User::factory()->create();
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('test.txt', 'Synthetic review example'));
        $this->expectException(ValidationException::class);
        app(DocumentLifecycleService::class)->transition($owner, $doc->id, DocumentStatus::RequiresReview, DocumentStatus::Validated);
    }
    public function test_generic_transition_cannot_bypass_processing_or_review(): void
    {
        $owner = User::factory()->create();
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('test.txt', 'Synthetic lifecycle guard'));
        $service = app(DocumentLifecycleService::class);
        foreach ([DocumentStatus::Processing, DocumentStatus::Rejected] as $target) {
            try {
                $service->transition($owner, $doc->id, DocumentStatus::Received, $target);
                $this->fail('Generic state bypass.');
            } catch (ValidationException) {
                $this->assertSame('received', $doc->refresh()->status);
            }
        }
        $this->assertDatabaseCount('document_state_events', 0);
    }
}
