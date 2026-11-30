<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
