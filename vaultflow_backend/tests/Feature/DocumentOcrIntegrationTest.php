<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Documents\BoundedDocumentProcess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class DocumentOcrIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public static function modes(): array { return ['scanned' => [false], 'mixed' => [true]]; }

    #[DataProvider('modes')]
    public function test_raster_pdf_preserves_minimal_ocr_evidence_and_requires_review(bool $mixed): void
    {
        $this->assertDatabaseCount('financial_documents', 0);
        $this->assertDatabaseCount('document_extractions', 0);
        $source = new \Dompdf\Dompdf();
        $source->loadHtml('<body style="font-size:30pt"><p>SYNTHETIC SCANNED DOCUMENT</p><p>TEST EVIDENCE</p></body>');
        $source->render();
        $png = app(BoundedDocumentProcess::class)->run(
            ['pdftoppm', '-f', '1', '-l', '1', '-scale-to', '1600', '-singlefile', '-png', '-'],
            $source->output(), 20, 16 * 1024 * 1024);
        $pdf = new \Dompdf\Dompdf();
        $prefix = $mixed ? '<p>Native synthetic text</p><div style="page-break-before:always"></div>' : '';
        $pdf->loadHtml('<body>'.$prefix.'<img style="width:480pt" src="data:image/png;base64,'.base64_encode($png).'"></body>');
        $pdf->render();
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $id = $this->postJson('/api/v1/documents', ['file' =>
            UploadedFile::fake()->createWithContent('scan.pdf', $pdf->output())])->assertOk()->json('data.id');
        $url = '/api/v1/documents/'.$id;
        $this->postJson($url.'/process')->assertOk()->assertJsonPath('data.status', 'requires_review');
        $evidence = $this->getJson($url.'/extractions/1')->assertOk()->json('data.evidence');
        $page = $mixed ? 2 : 1;
        $this->assertSame([$page], $evidence['ocr_pages']);
        $this->assertTrue($evidence['ocr_used']);
        $summary = $evidence['ocr_evidence'][$page];
        $this->assertSame('image_pixels', $summary['coordinate_space']);
        $this->assertGreaterThan(0, $summary['word_count']);
        $this->assertGreaterThan(0, $summary['width']);
        $this->assertArrayNotHasKey('text', $summary['boxes'][0]);
        $this->assertArrayHasKey('confidence', $summary['boxes'][0]);
        $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertUnprocessable();
        $this->assertDatabaseCount('document_extractions', 1);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('payslips', 0);
    }
    public function test_recognized_medical_scan_requires_explicit_review_of_both_dates(): void
    {
        $source = new \Dompdf\Dompdf();
        $source->loadHtml('<body style="font-family:DejaVu Sans;font-size:24pt"><p>Certificato medico</p><p>Inizio malattia: 01/02/2035</p><p>Prognosi fino al: 03/02/2035</p></body>');
        $source->render();
        $png = app(BoundedDocumentProcess::class)->run(
            ['pdftoppm', '-f', '1', '-l', '1', '-scale-to', '2000', '-singlefile', '-png', '-'],
            $source->output(), 20, 16 * 1024 * 1024);
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $id = $this->postJson('/api/v1/documents', ['file' =>
            UploadedFile::fake()->createWithContent('scan.png', $png)])->assertOk()->json('data.id');
        $url = '/api/v1/documents/'.$id;
        $this->postJson($url.'/process')->assertOk()->assertJsonPath('data.type', 'medical_certificate');
        $original = $this->getJson($url.'/extractions/1')->assertOk()->json('data.evidence');
        $this->assertTrue($original['ocr_used']);
        $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'confirm',
            'corrections' => ['absence_start' => '2035-02-01']])->assertUnprocessable();
        $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'confirm',
            'corrections' => ['absence_start' => '2035-02-01', 'absence_end' => '2035-02-03']])
            ->assertOk()->assertJsonPath('data.status', 'validated');
        $this->assertSame($original, $this->getJson($url.'/extractions/1')->assertOk()->json('data.evidence'));
        $this->assertDatabaseCount('payslips', 0);
        $this->assertDatabaseCount('transactions', 0);
    }
}
