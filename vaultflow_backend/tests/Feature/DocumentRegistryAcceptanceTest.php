<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\FinancialDocument;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentRecoveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

final class DocumentRegistryAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private function intake(User $owner): FinancialDocument
    {
        return app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent(
            'synthetic.txt', "Certificato medico\nInizio malattia: 01/02/2032\nPrognosi fino al: 03/02/2032"));
    }

    public function test_competence_is_stored_as_unverified_metadata(): void
    {
        $owner = User::factory()->create();
        $doc = app(DocumentProcessingService::class)->process($owner, $this->intake($owner)->id);
        $this->assertSame('2032-02-01', $doc->period_start->format('Y-m-d'));
        $this->assertSame('2032-02-03', $doc->period_end->format('Y-m-d'));
        $this->assertSame('unvalidated', $doc->validation_status);
        $this->assertNull($doc->processing_started_at);
    }

    public function test_expired_attempt_is_owner_and_revision_scoped_and_reprocessable(): void
    {
        $owner = User::factory()->create();
        $doc = $this->intake($owner);
        FinancialDocument::whereKey($doc->id)->update(['status' => 'processing', 'revision' => 1,
            'processing_started_at' => now()->subMinutes(31)]);
        $recovery = app(DocumentRecoveryService::class);
        $this->assertFalse($recovery->expire(User::factory()->create(), $doc->id, 1));
        $this->assertFalse($recovery->expire($owner, $doc->id, 0));
        $this->assertTrue($recovery->expire($owner, $doc->id, 1));
        $this->assertFalse($recovery->expire($owner, $doc->id, 1));
        $this->assertSame('processing_expired', $doc->refresh()->processing_error);
        $new = app(DocumentProcessingService::class)->process($owner, $doc->id);
        $this->assertSame(2, (int) $new->revision);
        $this->assertNull($new->processing_error);
        $this->assertSame('requires_review', $new->status);
    }
}
