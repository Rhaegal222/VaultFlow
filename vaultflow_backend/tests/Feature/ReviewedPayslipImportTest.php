<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Models\FinancialDocument;
use App\Models\User;
use App\Services\Documents\DocumentLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ReviewedPayslipImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_explicit_import_requires_confirmed_revision_and_is_idempotent(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner, ['*']);
        $text = "Busta paga\nCompetenza: 03/2035\nDatore di lavoro: Synthetic Employer\nTipo retribuzione: ordinaria\nRetribuzione lorda: 100,00\nNetto a pagare: 80,00";
        $id = $this->postJson('/api/v1/payslips', ['text' => $text])->assertStatus(202)->json('data.id');
        $url = '/api/v1/documents/'.$id;
        $this->postJson($url.'/process')->assertOk();
        $this->postJson($url.'/import-payslip', ['revision' => 1])->assertUnprocessable();
        $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertOk();
        $this->assertDatabaseCount('payslips', 0);
        $this->postJson($url.'/import-payslip', ['revision' => 2])->assertUnprocessable();
        $payslip = $this->postJson($url.'/import-payslip', ['revision' => 1])->assertOk()
            ->assertJsonPath('data.net_amount', '80.00')->assertJsonPath('data.financial_document_id', $id)->json('data.id');
        $this->postJson($url.'/import-payslip', ['revision' => 1])->assertOk()->assertJsonPath('data.id', $payslip);
        $this->assertDatabaseCount('payslips', 1);
        $this->assertDatabaseCount('transactions', 0);
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->postJson($url.'/import-payslip', ['revision' => 1])->assertNotFound();
    }

    public function test_unsupported_upload_receipt_is_not_a_completed_payslip(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner, ['*']);
        $text = 'Synthetic archive note without recognizable financial fields.';
        $submission = ['text' => $text];
        $id = $this->postJson('/api/v1/payslips', $submission)->assertStatus(202)
            ->assertJsonPath('data.status', 'received')->json('data.id');
        $url = '/api/v1/documents/'.$id;
        $this->assertDatabaseCount('payslips', 0);
        $this->postJson($url.'/process')->assertOk()->assertJsonPath('data.status', 'requires_review');
        $this->getJson($url.'/extractions/1')->assertOk()->assertJsonPath('data.parser_id', 'unclassified')
            ->assertJsonPath('data.evidence.warnings', ['unsupported_or_ambiguous_document']);
        $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertUnprocessable();
        $this->postJson($url.'/import-payslip', ['revision' => 1])->assertUnprocessable();
        // A lost submission response can be recovered, but 202 still does not mean imported.
        $this->postJson('/api/v1/payslips', $submission)->assertStatus(202)
            ->assertJsonPath('data.id', $id)->assertJsonPath('data.status', 'requires_review');
        $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'reject'])->assertOk()
            ->assertJsonPath('data.status', 'rejected');
        $this->postJson('/api/v1/payslips', $submission)->assertStatus(202)
            ->assertJsonPath('data.id', $id)->assertJsonPath('data.status', 'rejected');
        $this->postJson($url.'/import-payslip', ['revision' => 1])->assertUnprocessable();
        $this->assertDatabaseCount('financial_documents', 1);
        $this->assertDatabaseCount('document_extractions', 1);
        $this->assertDatabaseCount('document_reviews', 1);
        $this->assertDatabaseCount('payslips', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('salary_receipt_allocations', 0);
    }

    public function test_corrected_review_recovery_and_explicit_import_keep_payroll_and_cash_separate(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner, ['*']);
        $text = "Busta paga\nCompetenza: 07/2041\nDatore di lavoro: Synthetic Employer\nTipo retribuzione: ordinaria\nRetribuzione lorda: 73,42\nNetto a pagare: 51,36";
        $submission = ['text' => $text];
        $id = $this->postJson('/api/v1/payslips', $submission)->assertStatus(202)
            ->assertJsonPath('data.status', 'received')->json('data.id');
        $url = '/api/v1/documents/'.$id;
        $this->postJson($url.'/process')->assertOk()->assertJsonPath('data.status', 'requires_review');
        $this->getJson($url.'/extractions/1')->assertOk()->assertJsonPath('data.evidence.fields.net_minor', 5136);
        $review = ['revision' => 1, 'decision' => 'confirm', 'corrections' => ['net_minor' => 5261]];
        $this->postJson($url.'/review', $review)->assertOk()->assertJsonPath('data.status', 'validated');
        $this->assertDatabaseCount('payslips', 0);
        $this->postJson('/api/v1/payslips', $submission)->assertStatus(202)
            ->assertJsonPath('data.id', $id)->assertJsonPath('data.status', 'validated');
        $this->postJson($url.'/review', $review)->assertUnprocessable();
        $this->getJson($url.'/extractions/1')->assertOk()->assertJsonPath('data.evidence.fields.net_minor', 5136);
        $this->postJson($url.'/import-payslip', ['revision' => 2])->assertUnprocessable();
        $this->assertDatabaseCount('payslips', 0);
        $payslip = $this->postJson($url.'/import-payslip', ['revision' => 1])->assertOk()
            ->assertJsonPath('data.net_amount', '52.61')->assertJsonPath('data.financial_document_id', $id)->json('data.id');
        $this->postJson($url.'/import-payslip', ['revision' => 1])->assertOk()->assertJsonPath('data.id', $payslip);
        $this->postJson('/api/v1/payslips', $submission)->assertStatus(202)->assertJsonPath('data.id', $id);
        $this->assertDatabaseCount('payslips', 1);
        $this->assertDatabaseCount('document_reviews', 1);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('salary_receipt_allocations', 0);

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson($url)->assertNotFound();
        $this->getJson($url.'/extractions/1')->assertNotFound();
        $this->postJson($url.'/review', $review)->assertNotFound();
        $this->postJson($url.'/import-payslip', ['revision' => 1])->assertNotFound();
        $otherId = $this->postJson('/api/v1/payslips', $submission)->assertStatus(202)
            ->assertJsonPath('data.status', 'received')->json('data.id');
        self::assertNotSame($id, $otherId);
        $this->assertDatabaseCount('financial_documents', 2);
        $this->assertDatabaseCount('payslips', 1);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_failed_pdf_submission_remains_recoverable_without_automatic_retry_or_import(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $upload = fn () => ['file' => UploadedFile::fake()->createWithContent('broken.pdf', "%PDF-1.7\nInvalid synthetic PDF")];
        $id = $this->postJson('/api/v1/payslips', $upload())->assertStatus(202)
            ->assertJsonPath('data.status', 'received')->json('data.id');
        $url = '/api/v1/documents/'.$id;
        for ($revision = 1; $revision <= 3; $revision++) {
            $response = $this->postJson($url.'/process')->assertUnprocessable();
            $response->assertHeader('Pragma', 'no-cache');
            $this->assertStringNotContainsString('Invalid synthetic PDF', $response->getContent());
            $this->getJson($url)->assertOk()->assertJsonPath('data.status', 'failed')
                ->assertJsonPath('data.revision', $revision)->assertJsonMissingPath('data.encrypted_content');
            $this->postJson('/api/v1/payslips', $upload())->assertStatus(202)
                ->assertJsonPath('data.id', $id)->assertJsonPath('data.status', 'failed')
                ->assertJsonPath('data.revision', $revision);
            $this->getJson($url.'/extractions/'.$revision)->assertNotFound();
            $this->postJson($url.'/import-payslip', ['revision' => $revision])->assertUnprocessable();
        }
        $this->assertDatabaseHas('financial_documents', ['id' => $id, 'status' => 'failed',
            'revision' => 3, 'processing_error' => 'extraction_failed', 'processing_started_at' => null]);
        $this->assertDatabaseCount('financial_documents', 1);
        $this->assertDatabaseCount('document_extractions', 0);
        $this->assertDatabaseCount('document_reviews', 0);
        $this->assertDatabaseCount('payslips', 0);
        $this->assertDatabaseCount('salary_receipt_allocations', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_expired_payslip_attempt_resumes_explicitly_on_new_revision(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner, ['*']);
        $text = "Busta paga\nCompetenza: 11/2043\nDatore di lavoro: Synthetic Employer\nTipo retribuzione: ordinaria\nRetribuzione lorda: 83,57\nNetto a pagare: 61,24";
        $submission = ['text' => $text];
        $id = $this->postJson('/api/v1/payslips', $submission)->assertStatus(202)->json('data.id');
        $url = '/api/v1/documents/'.$id;

        // Simulate the durable claim left by an interrupted worker, not a real process crash.
        DB::transaction(function () use ($id) {
            FinancialDocument::query()->whereKey($id)->update(['status' => 'processing', 'revision' => 1,
                'processing_started_at' => now()->subMinutes(31)]);
            DocumentLifecycleService::record($id, DocumentStatus::Received, DocumentStatus::Processing);
        });
        $this->postJson('/api/v1/payslips', $submission)->assertStatus(202)
            ->assertJsonPath('data.id', $id)->assertJsonPath('data.status', 'processing')
            ->assertJsonPath('data.revision', 1);
        $this->postJson($url.'/import-payslip', ['revision' => 1])->assertUnprocessable();
        $this->artisan('documents:recover-expired')->expectsOutput('Expired attempts: 1')->assertSuccessful();
        $this->artisan('documents:recover-expired')->expectsOutput('Expired attempts: 0')->assertSuccessful();
        $this->getJson($url)->assertOk()->assertJsonPath('data.status', 'failed')->assertJsonPath('data.revision', 1);
        $this->assertDatabaseHas('financial_documents', ['id' => $id, 'processing_error' => 'processing_expired']);
        $this->postJson('/api/v1/payslips', $submission)->assertStatus(202)
            ->assertJsonPath('data.id', $id)->assertJsonPath('data.status', 'failed');
        $this->assertDatabaseCount('document_extractions', 0);
        $this->postJson($url.'/process')->assertOk()->assertJsonPath('data.status', 'requires_review')
            ->assertJsonPath('data.revision', 2);
        $this->getJson($url.'/extractions/1')->assertNotFound();
        $this->getJson($url.'/extractions/2')->assertOk()->assertJsonPath('data.evidence.fields.net_minor', 6124);
        $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertNotFound();
        $this->postJson($url.'/review', ['revision' => 2, 'decision' => 'confirm'])->assertOk();
        $this->assertDatabaseCount('payslips', 0);
        $this->postJson($url.'/import-payslip', ['revision' => 1])->assertUnprocessable();
        $payslip = $this->postJson($url.'/import-payslip', ['revision' => 2])->assertOk()
            ->assertJsonPath('data.net_amount', '61.24')->json('data.id');
        $this->postJson($url.'/import-payslip', ['revision' => 2])->assertOk()->assertJsonPath('data.id', $payslip);
        $this->assertDatabaseCount('financial_documents', 1);
        $this->assertDatabaseCount('document_extractions', 1);
        $this->assertDatabaseCount('document_reviews', 1);
        $this->assertDatabaseCount('payslips', 1);
        $this->assertDatabaseCount('salary_receipt_allocations', 0);
        $this->assertDatabaseCount('transactions', 0);
    }
}
