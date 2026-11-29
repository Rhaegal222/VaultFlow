<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Documents\BancoPostaStatementParser;
use App\Services\Documents\BoundedDocumentProcess;
use App\Services\Documents\PopplerPdfExtractor;
use PHPUnit\Framework\TestCase;

final class BancoPostaPositionedTest extends TestCase
{
    private function pdf(string $credit = '5,00'): \App\Data\Documents\PdfExtraction
    {
        $header = '<tr><td>Data contabile</td><td>Data valuta</td><td>Descrizione</td><td>Uscite</td><td>Entrate</td></tr>';
        $table = '<table style="width:100%;table-layout:fixed;font-size:9pt"><colgroup><col style="width:20%"><col style="width:20%"><col style="width:30%"><col style="width:15%"><col style="width:15%"></colgroup>';
        $pdf = new \Dompdf\Dompdf();
        $pdf->loadHtml('<body style="font-size:9pt"><p>BancoPosta</p><p>Estratto conto</p><p>Periodo: 01/01/2035 - 31/01/2035</p><p>Valuta: EUR</p><p>Saldo iniziale: 10,00</p>'
            .$table.$header.'<tr><td>02/01/2035</td><td>02/01/2035</td><td>Synthetic debit</td><td>2,00</td><td></td></tr><tr><td></td><td></td><td>wrapped detail</td><td></td><td></td></tr></table>'
            .'<div style="page-break-before:always">'.$table.$header.'<tr><td>03/01/2035</td><td>03/01/2035</td><td>Synthetic credit</td><td></td><td>'.$credit.'</td></tr></table><p>Saldo finale: 13,00</p><p>Totale entrate: 5,00</p><p>Totale uscite: 2,00</p></div></body>');
        $pdf->render();
        return (new PopplerPdfExtractor(new BoundedDocumentProcess()))->extract($pdf->output());
    }

    public function test_positioned_multipage_statement_balances_and_preserves_wrapped_description(): void
    {
        $result = (new BancoPostaStatementParser())->parse($this->pdf());
        $statement = $result->fields['statement'];
        $this->assertTrue($result->fields['validation']->balances());
        $this->assertCount(2, $statement->movements);
        $this->assertSame('Synthetic debit wrapped detail', $statement->movements[0]->description);
        $this->assertSame(-200, $statement->movements[0]->amountMinor);
        $this->assertSame(500, $statement->movements[1]->amountMinor);
        $this->assertSame(2, $statement->movements[1]->page);
        $this->assertSame(7, $statement->movements[0]->row);
        $this->assertSame([7, 8], array_column($statement->movements[0]->sourceRows, 'row'));
        $this->assertSame(2, $statement->movements[1]->row);
    }

    public function test_wrong_printed_total_prevents_validation(): void
    {
        $result = (new BancoPostaStatementParser())->parse($this->pdf('4,00'));
        $this->assertFalse($result->fields['validation']->balances());
        $this->assertContains('credits_total_mismatch', $result->warnings);
        $this->assertContains('closing_balance_mismatch', $result->warnings);
    }
}
