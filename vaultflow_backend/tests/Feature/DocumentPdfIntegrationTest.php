<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\FinancialDocument;
use App\Models\DocumentExtraction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class DocumentPdfIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function pdf(array $lines): UploadedFile
    {
        $pdf = new \Dompdf\Dompdf();
        $html = implode('', array_map(static fn (string $line): string =>
            '<div>'.htmlspecialchars($line, ENT_QUOTES, 'UTF-8').'</div>', $lines));
        $pdf->loadHtml('<html><body style="font-family:DejaVu Sans;font-size:10pt">'.$html.'</body></html>');
        $pdf->render();
        return UploadedFile::fake()->createWithContent('synthetic.pdf', $pdf->output());
    }

    public static function documents(): array
    {
        return [
            'medical' => [
                ['Certificato medico', 'Inizio malattia: 01/02/2032', 'Prognosi fino al: 03/02/2032'],
                'medical_certificate', 'absence_start', '2032-02-01',
            ],
            'payslip' => [
                ['Busta paga', 'Competenza: 02/2032', 'Datore di lavoro: Synthetic Employer',
                    'Retribuzione lorda: 100,00', 'Netto a pagare: 80,00'],
                'payslip', 'net_minor', 8000,
            ],
            'employment contract' => [
                ['Contratto di lavoro', 'Datore di lavoro: Synthetic Employer',
                    'Data assunzione: 01/02/2035', 'Tipo contratto: tempo indeterminato'],
                'employment_contract', 'contract_kind', 'permanent',
            ],
            'tax certificate' => [
                ['Certificazione Unica', 'Anno di imposta: 2035', 'Redditi da lavoro dipendente: 1.000,00'],
                'tax_certificate', 'employment_income_minor', 100000,
            ],
            'tax declaration' => [
                ['Modello 730', 'Anno di imposta: 2035', 'Reddito complessivo: 2.000,00'],
                'tax_document', 'total_income_minor', 200000,
            ],
            'loan' => [
                ['Contratto di finanziamento', 'Capitale finanziato: 1.000,00',
                    'Importo rata: 100,00', 'Durata in mesi: 12', 'TAN: 3,50 %'],
                'loan_document', 'nominal_rate_bps', 350,
            ],
            'bank intermediate format' => [
                ['BancoPosta', 'Estratto conto', 'Periodo: 01/01/2032 - 31/01/2032',
                    'Valuta: EUR', 'Saldo iniziale: 10,00', 'Saldo finale: 8,00',
                    'Totale entrate: 0,00', 'Totale uscite: 2,00',
                    '02/01/2032|02/01/2032|Synthetic debit|2,00|'],
                'bank_statement', 'statement.closingMinor', 800,
            ],
        ];
    }

    #[DataProvider('documents')]
    public function test_pdf_reaches_review_without_posting(array $lines, string $type, string $field, mixed $expected): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $id = $this->postJson('/api/v1/documents', ['file' => $this->pdf($lines)])
            ->assertOk()->assertJsonPath('data.mime_type', 'application/pdf')->json('data.id');
        $url = '/api/v1/documents/'.$id;
        $this->postJson($url.'/process')->assertOk()
            ->assertJsonPath('data.status', 'requires_review')->assertJsonPath('data.type', $type);
        $this->getJson($url.'/extractions/1')->assertOk()
            ->assertJsonPath('data.evidence.fields.'.$field, $expected)
            ->assertJsonPath('data.evidence.ocr_used', false);
        $this->assertDatabaseCount('payslips', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('document_reviews', 0);
        $this->assertDatabaseCount('document_extractions', 1);
    }

    public function test_corrupt_pdf_fails_without_extraction_or_posting(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $file = UploadedFile::fake()->createWithContent('broken.pdf', "%PDF-1.7\nInvalid synthetic PDF");
        $id = $this->postJson('/api/v1/documents', ['file' => $file])->assertOk()->json('data.id');
        $this->postJson('/api/v1/documents/'.$id.'/process')->assertUnprocessable();
        $this->assertDatabaseHas('financial_documents', ['id' => $id, 'status' => 'failed']);
        $this->assertDatabaseCount('document_extractions', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_original_and_extraction_are_encrypted_at_rest(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $id = $this->postJson('/api/v1/documents', ['file' => $this->pdf([
            'Certificato medico', 'Inizio malattia: 01/02/2032', 'Prognosi fino al: 03/02/2032',
        ])])->assertOk()->json('data.id');
        $this->postJson('/api/v1/documents/'.$id.'/process')->assertOk();
        $document = FinancialDocument::findOrFail($id);
        $extraction = DocumentExtraction::query()->where('financial_document_id', $id)->firstOrFail();
        $this->assertNotSame($document->encrypted_content, $document->getRawOriginal('encrypted_content'));
        $this->assertStringNotContainsString('2032-02-01', $extraction->getRawOriginal('payload'));
        $this->assertSame('2032-02-01', $extraction->payload['fields']['absence_start']);
    }
}
