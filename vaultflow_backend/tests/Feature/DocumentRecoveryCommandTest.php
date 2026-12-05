<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\FinancialDocument;
use App\Services\Documents\DocumentIngestionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

final class DocumentRecoveryCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_expires_only_stale_attempts_and_is_idempotent(): void
    {
        $owner = User::factory()->create();
        $service = app(DocumentIngestionService::class);
        $old = $service->ingest($owner, UploadedFile::fake()->createWithContent('old.txt', 'Synthetic old attempt'));
        $new = $service->ingest($owner, UploadedFile::fake()->createWithContent('new.txt', 'Synthetic new attempt'));
        FinancialDocument::whereKey($old->id)->update(['status' => 'processing', 'revision' => 1,
            'processing_started_at' => now()->subMinutes(31)]);
        FinancialDocument::whereKey($new->id)->update(['status' => 'processing', 'revision' => 1,
            'processing_started_at' => now()->subMinutes(5)]);
        $this->artisan('documents:recover-expired')->expectsOutput('Expired attempts: 1')->assertSuccessful();
        $this->assertSame('failed', $old->refresh()->status);
        $this->assertSame('processing', $new->refresh()->status);
        $this->artisan('documents:recover-expired')->expectsOutput('Expired attempts: 0')->assertSuccessful();
        $this->assertDatabaseCount('document_state_events', 1);
    }
}
