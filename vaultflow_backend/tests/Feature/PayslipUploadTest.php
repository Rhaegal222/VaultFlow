<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\AIProviderInterface;
use App\Models\User;
use App\Models\FinancialDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class PayslipUploadTest extends TestCase
{
    use RefreshDatabase;

    private function forbidAi(): void
    {
        $this->app->bind(AIProviderInterface::class, static function () {
            throw new \RuntimeException('External AI must not be resolved.');
        });
    }

    private function text(): string
    {
        return "Busta paga\nCompetenza: 03/2035\nDatore di lavoro: Synthetic Employer\nTipo retribuzione: ordinaria\nRetribuzione lorda: 100,00\nNetto a pagare: 80,00";
    }

    public function test_pdf_upload_enters_registry_without_ai_or_posting(): void
    {
        $this->forbidAi();
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $pdf = new \Dompdf\Dompdf();
        $pdf->loadHtml(implode('', array_map(static fn ($line) => '<div>'.htmlspecialchars($line).'</div>', explode("\n", $this->text()))));
        $pdf->render();
        $bytes = $pdf->output();
        $id = $this->postJson('/api/v1/payslips', ['file' => UploadedFile::fake()->createWithContent('test.pdf', $bytes)])
            ->assertStatus(202)->assertJsonPath('data.status', 'received')->json('data.id');
        $this->assertSame($bytes, base64_decode(FinancialDocument::findOrFail($id)->encrypted_content, true));
        $this->postJson('/api/v1/documents/'.$id.'/process')->assertOk()->assertJsonPath('data.status', 'requires_review');
        $this->getJson('/api/v1/documents/'.$id.'/extractions/1')->assertOk()->assertJsonPath('data.evidence.fields.net_minor', 8000);
        $this->assertDatabaseCount('payslips', 0);
    }

    public function test_text_upload_is_idempotent_and_does_not_require_ai_consent(): void
    {
        $this->forbidAi();
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $id = $this->postJson('/api/v1/payslips', ['text' => $this->text()])->assertStatus(202)->json('data.id');
        $this->postJson('/api/v1/payslips', ['text' => $this->text(), 'authorize_ai_processing' => true])
            ->assertStatus(202)->assertJsonPath('data.id', $id);
        $this->assertDatabaseCount('financial_documents', 1);
        $this->assertDatabaseCount('payslips', 0);
    }

    public function test_missing_or_ambiguous_input_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->postJson('/api/v1/payslips', [])->assertUnprocessable();
        $pdf = new \Dompdf\Dompdf();
        $pdf->loadHtml('<p>Synthetic</p>');
        $pdf->render();
        $this->postJson('/api/v1/payslips', ['text' => $this->text(),
            'file' => UploadedFile::fake()->createWithContent('test.pdf', $pdf->output())])->assertUnprocessable();
        $this->assertDatabaseCount('financial_documents', 0);
    }

    public function test_retired_direct_persistence_fails_closed(): void
    {
        $this->forbidAi();
        $this->expectException(\RuntimeException::class);
        app(\App\Services\Payslips\PayslipExtractionService::class)->extractAndStore(User::factory()->create(), $this->text());
    }
}
