<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\AIProviderInterface;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Covers the payslip upload endpoint end to end, for both accepted inputs:
 * a raw PDF file (new — see PdfTextExtractionService) and already-extracted
 * text (the original behaviour). The AI provider is faked so these don't
 * depend on Ollama/OpenAI/Anthropic being configured.
 */
class PayslipUploadTest extends TestCase
{
    use RefreshDatabase;

    private function fakeAiProvider(string $response): void
    {
        $fake = new class($response) implements AIProviderInterface
        {
            public function __construct(private string $response) {}

            public function chat(string $systemPrompt, string $userMessage, array $options = []): string
            {
                return $this->response;
            }

            public function isAvailable(): bool
            {
                return true;
            }
        };

        $this->app->bind(AIProviderInterface::class, fn () => $fake);
    }

    private function aiResponse(): string
    {
        return <<<'JSON'
{"month": "2026-03-01", "employer": "Acme SRL", "gross_amount": 2800.00, "net_amount": 2103.45, "worked_hours": 168.0, "inps_contribution": 262.00, "irpef_withholding": 434.55, "extra": {}}
JSON;
    }

    public function test_it_extracts_and_stores_a_payslip_uploaded_as_a_pdf_file(): void
    {
        $this->fakeAiProvider($this->aiResponse());
        Sanctum::actingAs(User::factory()->create(), ['*']);

        $pdfPath = sys_get_temp_dir().'/payslip_upload_test.pdf';
        file_put_contents(
            $pdfPath,
            Pdf::loadHTML('<html><body><p>Busta Paga Marzo 2026 - Netto: 2103.45</p></body></html>')->output()
        );
        $file = new UploadedFile($pdfPath, 'payslip.pdf', 'application/pdf', null, true);

        $response = $this->postJson('/api/v1/payslips', ['file' => $file, 'authorize_ai_processing' => true]);

        unlink($pdfPath);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'employer' => 'Acme SRL',
                    'net_amount' => '2103.45',
                    'source_file_name' => 'payslip.pdf',
                ],
            ]);

        $this->assertDatabaseHas('payslips', ['employer' => 'Acme SRL']);
    }

    public function test_it_extracts_and_stores_a_payslip_uploaded_as_plain_text(): void
    {
        $this->fakeAiProvider($this->aiResponse());
        Sanctum::actingAs(User::factory()->create(), ['*']);

        $response = $this->postJson('/api/v1/payslips', [
            'authorize_ai_processing' => true,
            'text' => 'Busta paga di marzo 2026, netto 2103.45 euro, lordo 2800 euro.',
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true, 'data' => ['employer' => 'Acme SRL']]);
    }

    public function test_it_rejects_an_upload_with_neither_file_nor_text(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);

        $response = $this->postJson('/api/v1/payslips', []);

        $response->assertStatus(422);
    }

    public function test_it_returns_422_when_the_uploaded_pdf_has_no_extractable_text(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);

        $pdfPath = sys_get_temp_dir().'/payslip_upload_empty_test.pdf';
        file_put_contents($pdfPath, Pdf::loadHTML('<html><body></body></html>')->output());
        $file = new UploadedFile($pdfPath, 'empty.pdf', 'application/pdf', null, true);

        $response = $this->postJson('/api/v1/payslips', ['file' => $file, 'authorize_ai_processing' => true]);

        unlink($pdfPath);

        $response->assertStatus(422);
        $this->assertDatabaseCount('payslips', 0);
    }
}
