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
        $this->assertDatabaseCount('payslips', 1);
        $this->assertDatabaseCount('transactions', 0);
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->postJson($url.'/import-payslip', ['revision' => 1])->assertNotFound();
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
    }
}
