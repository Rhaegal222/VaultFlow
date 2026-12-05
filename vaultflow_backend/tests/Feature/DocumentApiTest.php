<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class DocumentApiTest extends TestCase
{
    use RefreshDatabase;

    private function upload(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('synthetic.txt', "Certificato medico\nInizio malattia: 01/02/2032\nPrognosi fino al: 03/02/2032");
    }

    public function test_authenticated_owner_can_ingest_process_and_review(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $id = $this->postJson('/api/v1/documents', ['file' => $this->upload()])
            ->assertOk()->assertJsonMissingPath('data.encrypted_content')->json('data.id');
        $this->postJson('/api/v1/documents', ['file' => $this->upload()])->assertOk()->assertJsonPath('data.id', $id);
        $this->getJson('/api/v1/documents')->assertOk()->assertJsonPath('data.total', 1);
        $this->postJson('/api/v1/documents/'.$id.'/process')->assertOk()->assertJsonPath('data.status', 'requires_review');
        $this->getJson('/api/v1/documents/'.$id.'/extractions/1')->assertOk()->assertJsonPath('data.evidence.fields.absence_start', '2032-02-01');
        $this->postJson('/api/v1/documents/'.$id.'/review', ['revision' => 1, 'decision' => 'confirm'])
            ->assertOk()->assertJsonPath('data.status', 'validated');
        $this->deleteJson('/api/v1/documents/'.$id)->assertStatus(409);
        $this->assertDatabaseCount('payslips', 0);
    }

    public function test_foreign_document_is_not_visible_or_mutable(): void
    {
        $owner = User::factory()->create();
        $id = app(DocumentIngestionService::class)->ingest($owner, $this->upload())->id;
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $url = '/api/v1/documents/'.$id;
        $this->getJson($url)->assertNotFound();
        $this->getJson($url.'/extractions/1')->assertNotFound();
        $this->postJson($url.'/process')->assertNotFound();
        $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'reject'])->assertNotFound();
        $this->deleteJson($url)->assertNotFound();
        $this->getJson('/api/v1/documents')->assertOk()->assertJsonPath('data.total', 0);
    }

    public function test_unauthenticated_cannot_list(): void
    {
        $this->getJson('/api/v1/documents')->assertUnauthorized();
    }

    public function test_temporary_token_cannot_list(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['issue:2fa']);
        $this->getJson('/api/v1/documents')->assertForbidden();
    }

    public function test_owner_can_delete_unvalidated_document(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $id = $this->postJson('/api/v1/documents', ['file' => $this->upload()])->assertOk()->json('data.id');
        $this->deleteJson('/api/v1/documents/'.$id)->assertOk();
        $this->getJson('/api/v1/documents/'.$id)->assertNotFound();
    }
    public function test_processing_limit_is_separate_from_upload_and_reads(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $id = $this->postJson('/api/v1/documents', ['file' => $this->upload()])
            ->assertOk()->json('data.id');
        $url = '/api/v1/documents/'.$id;
        for ($i = 0; $i < 5; $i++) {
            $this->getJson($url)->assertOk();
        }
        for ($i = 0; $i < 3; $i++) {
            $this->postJson($url.'/process')->assertOk();
        }
        $this->postJson($url.'/reprocess')->assertStatus(429);
        $this->getJson($url)->assertOk();
        $this->postJson('/api/v1/documents', ['file' => $this->upload()])->assertOk();
    }
    public function test_document_and_payroll_responses_are_not_cacheable(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $id = $this->postJson('/api/v1/documents', ['file' => $this->upload()])
            ->assertOk()->json('data.id');
        $url = '/api/v1/documents/'.$id;
        $this->postJson($url.'/process')->assertOk();
        foreach (['/api/v1/documents', $url, $url.'/history', $url.'/extractions/1', '/api/v1/payslips'] as $path) {
            $response = $this->getJson($path)->assertOk();
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
            $response->assertHeader('Pragma', 'no-cache');
        }
    }
    public function test_sensitive_error_responses_are_not_cacheable(): void
    {
        $this->getJson('/api/v1/documents')->assertUnauthorized()->assertHeader('Pragma', 'no-cache');
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->postJson('/api/v1/documents', [])->assertUnprocessable()->assertHeader('Pragma', 'no-cache');
        $response = $this->getJson('/api/v1/documents/00000000-0000-4000-8000-000000000001')->assertNotFound();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
    public function test_deletion_removes_unapproved_evidence_and_reviews_atomically(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $id = $this->postJson('/api/v1/documents', ['file' => $this->upload()])->assertOk()->json('data.id');
        $url = '/api/v1/documents/'.$id;
        $this->postJson($url.'/process')->assertOk();
        $this->postJson($url.'/review', ['revision'=>1,'decision'=>'reject'])->assertOk();
        $this->assertDatabaseCount('document_reviews', 1);
        $this->deleteJson($url)->assertOk();
        foreach (['financial_documents','document_extractions','document_reviews','document_state_events'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->getJson($url.'/history')->assertNotFound();
    }

    public function test_historical_approval_prevents_deletion_even_if_status_changes(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $id = $this->postJson('/api/v1/documents', ['file'=>$this->upload()])->assertOk()->json('data.id');
        $url = '/api/v1/documents/'.$id;
        $this->postJson($url.'/process')->assertOk();
        $this->postJson($url.'/review', ['revision'=>1,'decision'=>'confirm'])->assertOk();
        // Simulate a future workflow reopening a previously validated document.
        \App\Models\FinancialDocument::query()->whereKey($id)->update(['status'=>'pending']);
        $this->deleteJson($url)->assertStatus(409);
        $this->assertDatabaseCount('document_extractions', 1);
        $this->assertDatabaseCount('document_reviews', 1);
    }
}
