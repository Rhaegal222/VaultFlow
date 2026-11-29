<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Payslips\PdfTextExtractionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PdfTextExtractionServiceTest extends TestCase
{
    public function test_it_extracts_text_from_a_real_pdf(): void
    {
        $pdfPath = sys_get_temp_dir().'/pdf_text_extraction_test.pdf';
        file_put_contents(
            $pdfPath,
            Pdf::loadHTML('<html><body><p>Busta Paga Marzo 2026</p><p>Netto: 2103.45</p></body></html>')->output()
        );

        $file = new UploadedFile($pdfPath, 'payslip.pdf', 'application/pdf', null, true);

        $text = (new PdfTextExtractionService())->extractText($file);

        $this->assertStringContainsString('Busta Paga Marzo 2026', $text);
        $this->assertStringContainsString('2103.45', $text);

        unlink($pdfPath);
    }

    public function test_it_throws_when_the_pdf_has_no_extractable_text(): void
    {
        $pdfPath = sys_get_temp_dir().'/pdf_text_extraction_empty_test.pdf';
        file_put_contents($pdfPath, Pdf::loadHTML('<html><body></body></html>')->output());

        $file = new UploadedFile($pdfPath, 'empty.pdf', 'application/pdf', null, true);

        $this->expectException(\RuntimeException::class);

        try {
            (new PdfTextExtractionService())->extractText($file);
        } finally {
            unlink($pdfPath);
        }
    }

    public function test_it_throws_on_a_file_that_is_not_a_valid_pdf(): void
    {
        $path = sys_get_temp_dir().'/not_a_pdf_test.pdf';
        file_put_contents($path, 'this is definitely not a PDF');

        $file = new UploadedFile($path, 'fake.pdf', 'application/pdf', null, true);

        $this->expectException(\RuntimeException::class);

        try {
            (new PdfTextExtractionService())->extractText($file);
        } finally {
            unlink($path);
        }
    }
}
