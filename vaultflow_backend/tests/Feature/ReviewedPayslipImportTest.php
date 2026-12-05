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

    /** Payroll evidence alone never enrolls an account or posts canonical cash. */
    private function assertNoCanonicalCash(): void
    {
        foreach (['ledger_accounts', 'ledger_postings', 'ledger_posting_sources',
            'salary_receipt_decisions', 'salary_receipt_allocations', 'salary_receipt_active',
            'p2_active_movement_reservations'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    public function test_explicit_import_requires_confirmed_revision_and_is_idempotent(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner, ['*']);
        $text = "Busta paga\nCompetenza: 03/2035\nDatore di lavoro: Synthetic Employer\nTipo retribuzione: ordinaria\nRetribuzione lorda: 100,00\nNetto a pagare: 80,00";
        $id = $this->postJson('/api/v1/payslips', ['text' => $text])->assertStatus(202)->json('data.id');
        $url = '/api/v1/documents/'.$id;
        $this->postJson($url.'/process')->assertOk();
        $this->postJson($url.'/import-payslip', ['revision' => 1])->assertUnprocessable()
            ->assertJsonPath('success', false)->assertJsonPath('errors.code', 'PAYSLIP_IMPORT_REJECTED')
            ->assertJsonMissingPath('data');
        $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertOk();
        $this->assertDatabaseCount('payslips', 0);
        $this->postJson($url.'/import-payslip', ['revision' => 2])->assertUnprocessable()
            ->assertJsonPath('success', false)->assertJsonPath('errors.code', 'PAYSLIP_IMPORT_REJECTED')
            ->assertJsonMissingPath('data');
        $first = $this->postJson($url.'/import-payslip', ['revision' => 1])->assertOk()
            ->assertJsonPath('data.net_amount', '80.00')->assertJsonPath('data.financial_document_id', $id)
            ->assertJsonPath('data.contract', 'payslip_import_receipt_v1')
            ->assertJsonPath('data.revision', 1)->assertJsonPath('data.import_status', 'imported')
            ->assertJsonPath('data.posting_authority', false);
        $receipt = $first->json('data');
        $this->assertEqualsCanonicalizing(['contract', 'id', 'financial_document_id', 'document_extraction_id',
            'revision', 'import_status', 'posting_authority', 'payment_kind', 'month', 'employer',
            'gross_amount', 'net_amount', 'worked_hours', 'inps_contribution', 'irpef_withholding',
            'created_at', 'updated_at'], array_keys($receipt));
        $this->postJson($url.'/import-payslip', ['revision' => 1])->assertOk()
            ->assertJsonPath('data.id', $receipt['id'])
            ->assertJsonPath('data.document_extraction_id', $receipt['document_extraction_id'])
            ->assertJsonPath('data.revision', 1)->assertJsonPath('data.posting_authority', false);
        $uppercaseUrl = '/api/v1/documents/'.strtoupper($id);
        $this->postJson($uppercaseUrl.'/import-payslip', ['revision' => 1])->assertOk()
            ->assertJsonPath('data.id', $receipt['id'])
            ->assertJsonPath('data.financial_document_id', $id)
            ->assertJsonPath('data.document_extraction_id', $receipt['document_extraction_id'])
            ->assertJsonPath('data.revision', 1)
            ->assertJsonPath('data.posting_authority', false);
        $this->getJson($uppercaseUrl.'/import-payslip?revision=1')->assertOk()
            ->assertJsonPath('data.financial_document_id', $id)
            ->assertJsonPath('data.payslip_id', $receipt['id'])
            ->assertJsonPath('data.document_extraction_id', $receipt['document_extraction_id'])
            ->assertJsonPath('data.posting_authority', false)
            ->assertJsonPath('data.retry_authority', false);
        $this->assertDatabaseCount('payslips', 1);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertNoCanonicalCash();
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->postJson($url.'/import-payslip', ['revision' => 1])->assertNotFound();
        $this->postJson($uppercaseUrl.'/import-payslip', ['revision' => 1])->assertNotFound();
        $this->getJson($uppercaseUrl.'/import-payslip?revision=1')->assertNotFound();
        $this->assertDatabaseCount('payslips', 1);
        $this->assertNoCanonicalCash();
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
        $this->assertNoCanonicalCash();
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
        $this->assertNoCanonicalCash();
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
        $this->assertNoCanonicalCash();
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
        $this->assertNoCanonicalCash();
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
        $this->assertNoCanonicalCash();
    }

    public function test_lost_import_response_can_be_reconciled_without_reissuing_mutation(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner, ['*']);
        $text = "Busta paga\nCompetenza: 06/2037\nDatore di lavoro: Synthetic Workshop\nTipo retribuzione: ordinaria\nRetribuzione lorda: 300,00\nNetto a pagare: 240,00";
        $id = $this->postJson('/api/v1/payslips', ['text' => $text])->assertStatus(202)->json('data.id');
        $url = '/api/v1/documents/'.$id;
        $import = $url.'/import-payslip';
        $this->getJson($import)->assertUnprocessable();
        $this->getJson($import.'?revision=0')->assertUnprocessable();
        $this->getJson($import.'?revision=2147483648')->assertUnprocessable();
        $this->getJson($import.'?revision=1')->assertOk()
            ->assertJsonPath('data.import_status', 'not_observed')
            ->assertJsonPath('data.payslip_id', null)
            ->assertJsonPath('data.retry_authority', false);
        $this->postJson($url.'/process')->assertOk();
        $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertOk();
        $this->getJson($import.'?revision=1')->assertOk()
            ->assertJsonPath('data.import_status', 'not_observed')
            ->assertJsonPath('data.posting_authority', false);
        $this->assertDatabaseCount('payslips', 0);

        // Deliberately discard the response body as a simulated lost client receipt.
        $this->postJson($import, ['revision' => 1])->assertOk();
        $persisted = \App\Models\Payslip::query()->where('financial_document_id', $id)->sole();
        $result = $this->getJson($import.'?revision=1')->assertOk();
        $this->assertStringContainsString('no-store', $result->headers->get('Cache-Control'));
        $result->assertExactJson(['success' => true, 'message' => 'Success', 'data' => [
            'contract' => 'payslip_import_observation_v1',
            'financial_document_id' => $id,
            'revision' => 1,
            'import_status' => 'observed_imported',
            'payslip_id' => $persisted->getKey(),
            'document_extraction_id' => $persisted->document_extraction_id,
            'posting_authority' => false,
            'retry_authority' => false,
        ]]);
        $this->getJson($import.'?revision=1')->assertOk()->assertJsonPath('data.payslip_id', $persisted->getKey());
        $this->getJson($import.'?revision=2')->assertOk()
            ->assertJsonPath('data.import_status', 'not_observed')
            ->assertJsonPath('data.payslip_id', null)
            ->assertJsonPath('data.document_extraction_id', null)
            ->assertJsonPath('data.retry_authority', false);

        $foreign = User::factory()->create();
        Sanctum::actingAs($foreign, ['*']);
        $this->getJson($import.'?revision=1')->assertNotFound();
        $this->getJson('/api/v1/documents/'.\Illuminate\Support\Str::uuid().'/import-payslip?revision=1')->assertNotFound();
        Sanctum::actingAs($owner, ['*']);

        // Synthetic inconsistent ownership: never expose a mismatched payroll record.
        \Illuminate\Support\Facades\DB::table('payslips')->where('id', $persisted->getKey())
            ->update(['user_id' => $foreign->getKey()]);
        $this->getJson($import.'?revision=1')->assertOk()
            ->assertJsonPath('data.import_status', 'not_observed')
            ->assertJsonPath('data.payslip_id', null)
            ->assertJsonPath('data.document_extraction_id', null);
        $this->assertDatabaseCount('payslips', 1);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertNoCanonicalCash();
    }
}
