<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Documents\BoundedDocumentProcess;
use App\Services\Documents\PopplerPdfExtractor;
use App\Services\Documents\PdfLayoutRows;
use PHPUnit\Framework\TestCase;

final class PopplerPdfExtractorTest extends TestCase
{
    public function test_positioned_rows_and_page_order(): void
    {
        $pdf = new \Dompdf\Dompdf();
        $pdf->loadHtml('<table style="width:100%"><tr><td>DATE</td><td>DEBIT</td><td>CREDIT</td></tr><tr><td>01/02/2035</td><td>10.00</td><td>0.00</td></tr></table><p style="page-break-before:always">SECOND PAGE</p>');
        $pdf->render();
        $result = (new PopplerPdfExtractor(new BoundedDocumentProcess()))->extract($pdf->output());
        $this->assertCount(2, $result->pages);
        $this->assertStringContainsString('SECOND PAGE', $result->pages[1]);
        $rows = (new PdfLayoutRows())->rows($result->positionedPages[1]);
        $header = array_values(array_filter($rows, static fn ($row) => in_array('DATE', array_column($row['words'], 'text'), true)))[0];
        $this->assertSame(['DATE', 'DEBIT', 'CREDIT'], array_column($header['words'], 'text'));
        $this->assertGreaterThan($header['words'][0]['x_min'], $header['words'][1]['x_min']);
    }

    public function test_blank_page_is_preserved_for_ocr(): void
    {
        $pdf = new \Dompdf\Dompdf();
        $pdf->loadHtml('<p>FIRST PAGE</p><div style="page-break-before:always;height:50pt"></div>');
        $pdf->render();
        $result = (new PopplerPdfExtractor(new BoundedDocumentProcess()))->extract($pdf->output());
        $this->assertSame([2], $result->pagesWithoutText());
        $this->assertSame([], $result->positionedPages[2]['words']);
    }

    public function test_corrupt_pdf_fails_closed(): void
    {
        $this->expectException(\RuntimeException::class);
        (new PopplerPdfExtractor(new BoundedDocumentProcess()))->extract("%PDF-1.7\ninvalid");
    }

    public function test_password_protected_pdf_is_rejected(): void
    {
        $pdf = new \Dompdf\Dompdf();
        $pdf->loadHtml('<p>Synthetic encrypted test</p>');
        $pdf->render();
        $pdf->getCanvas()->get_cpdf()->setEncryption('synthetic-password', 'synthetic-owner');
        $this->expectException(\RuntimeException::class);
        (new PopplerPdfExtractor(new BoundedDocumentProcess()))->extract($pdf->output());
    }

    public function test_subprocess_timeout_is_enforced(): void
    {
        $this->expectException(\RuntimeException::class);
        (new BoundedDocumentProcess())->run([PHP_BINARY, '-r', 'sleep(5);'], '', 1, 100);
    }
}
