<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Documents\PdfExtraction;
use App\Services\Documents\BancoPostaStatementParser;
use App\Services\Documents\TradeRepublicStatementParser;
use App\Services\Documents\StatementValidator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class DelimitedStatementParserTest extends TestCase
{
    public function test_bancoposta_preserves_repeated_rows_across_pages(): void
    {
        $document = new PdfExtraction([
            "BancoPosta\nEstratto conto\nPeriodo: 01/01/2032 - 31/01/2032\nValuta: EUR\nSaldo iniziale: 10,00\nSaldo finale: 6,00\nTotale entrate: 0,00\nTotale uscite: 4,00\n02/01/2032|02/01/2032|Synthetic debit|2,00|",
            "02/01/2032|02/01/2032|Synthetic debit|2,00|",
        ]);
        $statement = (new BancoPostaStatementParser())->parseStatement($document);
        $this->assertCount(2, $statement->movements);
        $this->assertSame(2, $statement->movements[1]->page);
        $this->assertTrue((new StatementValidator())->validate($statement)->balances());
    }

    public function test_broker_fractional_trade_is_not_ordinary_expense(): void
    {
        $document = new PdfExtraction(["Trade Republic\nStatement\nPeriod: 2032-01-01 - 2032-01-31\nCurrency: EUR\nOpening balance: 20.00\nClosing balance: 15.00\nTotal credits: 0.00\nTotal debits: 5.00\n2032-01-02|buy|Synthetic trade|-5.00|15.00|XS0000000001|0.125"]);
        $statement = (new TradeRepublicStatementParser())->parseStatement($document);
        $this->assertSame('investment_trade', $statement->movements[0]->kind);
        $this->assertSame('0.125', $statement->movements[0]->quantity);
        $this->assertTrue((new StatementValidator())->validate($statement)->balances());
    }

    public function test_unsupported_layout_fails_closed(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new BancoPostaStatementParser())->parseStatement(new PdfExtraction(["BancoPosta\nEstratto conto\nUnstructured financial row"]));
    }
}
