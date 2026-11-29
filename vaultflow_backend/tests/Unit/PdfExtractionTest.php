<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Documents\PdfExtraction;
use App\Services\Documents\SmalotPdfExtractor;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class PdfExtractionTest extends TestCase
{
    public function test_page_order_and_missing_text_are_preserved(): void
    {
        $result = new PdfExtraction(['first', '', 'third']);
        $this->assertSame([2], $result->pagesWithoutText());
        $this->assertSame("first\n\f\n\n\f\nthird", $result->text());
    }

    public function test_invalid_binary_is_rejected(): void
    {
        $this->expectException(RuntimeException::class);
        (new SmalotPdfExtractor())->extract('not a PDF');
    }

    public function test_real_synthetic_multipage_pdf_is_extracted(): void
    {
        $pdf = new \Dompdf\Dompdf();
        $pdf->loadHtml('<p>FIRST SYNTHETIC PAGE</p><p style="page-break-before: always">SECOND SYNTHETIC PAGE</p>');
        $pdf->render();
        $result = (new SmalotPdfExtractor())->extract($pdf->output());
        $this->assertCount(2, $result->pages);
        $this->assertStringContainsString('FIRST SYNTHETIC PAGE', $result->pages[0]);
        $this->assertStringContainsString('SECOND SYNTHETIC PAGE', $result->pages[1]);
    }
}
