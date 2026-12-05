<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Documents\TradeRepublicStatementParser;
use App\Services\Documents\PopplerPdfExtractor;
use App\Services\Documents\BoundedDocumentProcess;
use PHPUnit\Framework\TestCase;

final class TradeRepublicCustodyLayoutTest extends TestCase
{
    private function pdf(string $total = '25.00'): \App\Data\Documents\PdfExtraction
    {
        $pdf = new \Dompdf\Dompdf();
        $pdf->setPaper('a3', 'landscape');
        $pdf->loadHtml('<body style="font-size:10pt"><p>Trade Republic</p><p>Statement</p><p>Period: 2035-01-01 - 2035-01-31</p><p>Currency: EUR</p><p>Opening balance: 10.00</p><p>Cash activity</p>'
            .'<table style="width:100%;table-layout:fixed"><tr><td>Date</td><td>Type</td><td>Description</td><td>Debit</td><td>Credit</td><td>Balance</td><td>ISIN</td><td>Quantity</td></tr>'
            .'<tr><td>2035-01-02</td><td>Interest</td><td>Synthetic interest</td><td></td><td>1.00</td><td>11.00</td><td></td><td></td></tr></table>'
            .'<p>Closing balance: 11.00</p><p>Total credits: 1.00</p><p>Total debits: 0.00</p>'
            .'<div style="page-break-before:always"><p>Custody</p><p>Valuation date: 2035-01-31</p>'
            .'<table style="width:100%;table-layout:fixed"><tr><td>ISIN</td><td>Quantity</td><td>Value EUR</td></tr>'
            .'<tr><td>XS0000000001</td><td>0.125</td><td>25.00</td></tr></table><p>Total custody value EUR: '.$total.'</p></div></body>');
        $pdf->render();
        return (new PopplerPdfExtractor(new BoundedDocumentProcess()))->extract($pdf->output());
    }

    public function test_generated_pdf_keeps_custody_separate_from_cash(): void
    {
        $result = (new TradeRepublicStatementParser())->parse($this->pdf());
        $this->assertTrue($result->fields['validation']->balances());
        $this->assertSame(1100, $result->fields['statement']->closingMinor);
        $this->assertCount(1, $result->fields['statement']->movements);
        $this->assertSame(2500, $result->fields['custody']['total_value_minor']);
        $this->assertSame('0.125', $result->fields['custody']['positions'][0]['quantity']);
        $this->assertSame(2, $result->fields['custody']['positions'][0]['page']);
        $this->assertContains('custody_requires_separate_review', $result->warnings);
    }

    public function test_inconsistent_custody_total_fails_closed(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new TradeRepublicStatementParser())->parse($this->pdf('24.00'));
    }
}
