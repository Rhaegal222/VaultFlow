<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\FinancialDocument;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DocumentIngestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_identical_uploads_are_idempotent_and_owner_scoped(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $service = app(DocumentIngestionService::class);
        $bytes = "Synthetic document\nReference A\n";
        $file = UploadedFile::fake()->createWithContent('example.txt', $bytes);
        $first = $service->ingest($owner, $file);
        $again = $service->ingest($owner, $file);
        $separate = $service->ingest($other, $file);

        $this->assertSame($first->id, $again->id);
        $this->assertNotSame($first->id, $separate->id);
        $this->assertSame(2, FinancialDocument::query()->count());
        $this->assertSame('received', $first->status);
        $this->assertSame('unvalidated', $first->validation_status);
        $this->assertSame(hash('sha256', $bytes), $first->content_hash);
        $this->assertSame($bytes, base64_decode($first->encrypted_content, true));
        $this->assertArrayNotHasKey('encrypted_content', $first->toArray());
        $this->assertNotSame(base64_encode($bytes), DB::table('financial_documents')->where('id', $first->id)->value('encrypted_content'));
    }

    public function test_changed_content_is_a_distinct_document(): void
    {
        $owner = User::factory()->create();
        $service = app(DocumentIngestionService::class);
        $first = $service->ingest($owner, UploadedFile::fake()->createWithContent('example.txt', 'Synthetic version A'));
        $second = $service->ingest($owner, UploadedFile::fake()->createWithContent('example.txt', 'Synthetic version B'));
        $this->assertNotSame($first->id, $second->id);
    }

    public function test_empty_upload_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        app(DocumentIngestionService::class)->ingest(User::factory()->create(), UploadedFile::fake()->createWithContent('empty.txt', ''));
    }
}
