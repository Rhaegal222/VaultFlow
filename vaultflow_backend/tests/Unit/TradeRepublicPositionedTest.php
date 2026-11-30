<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Documents\PdfExtraction;
use App\Services\Documents\TradeRepublicStatementParser;
use PHPUnit\Framework\TestCase;

final class TradeRepublicPositionedTest extends TestCase
{
    private function layout(bool $badBalance = false, bool $custody = false, bool $dual = false, string $value = '2035-02-01', bool $mixed = false): PdfExtraction
    {
        // Synthetic geometry, independent of any actual customer document.
        $page = static function (array $rows): array {
            $words = [];
            foreach ($rows as $i => $cells) {
                foreach ($cells as $column => $text) {
                    if ($text === '') {
                        continue;
                    }
                    $x = 10 + $column * 100;
                    foreach (explode(' ', $text) as $word) {
                        $width = strlen($word) * 4;
                        $words[] = ['text' => $word, 'x_min' => $x, 'x_max' => $x + $width,
                            'y_min' => 10 + 16 * $i, 'y_max' => 20 + 16 * $i];
                        $x += $width + 3;
                    }
                }
            }
            return ['width' => 950, 'height' => 600, 'words' => $words];
        };
        $header = ['Date', 'Type', 'Description', 'Debit', 'Credit', 'Balance', 'ISIN', 'Quantity'];
        $rows = [
            1 => [['Trade Republic'], ['Statement'], ['Period: 2035-01-01 - 2035-01-31'],
                ['Currency: EUR'], ['Opening balance: 20.00'], ['Cash activity'], $header,
                ['2035-01-02', 'Savings plan', 'Synthetic trade', '5.00', '', '15.00', 'XS0000000001', '0.125']],
            2 => [$header, ['', '', 'wrapped detail'],
                ['2035-01-03', 'MMF buy', 'Synthetic fund', '3.00', '', $badBalance ? '11.00' : '12.00', 'XS0000000002', '0.03'],
                ['2035-01-04', 'Interest', 'Synthetic interest', '', '1.00', '13.00', '', ''],
                ['Closing balance: 13.00'], ['Total credits: 1.00'], ['Total debits: 8.00'],
                ...($custody ? [['Custody']] : [])],
        ];
        if ($dual) {
            foreach ($rows as $pageNumber => &$pageRows) {
                if ($mixed && $pageNumber === 2) {
                    continue;
                }
                foreach ($pageRows as &$row) {
                    if ($row === $header) {
                        $row[0] = 'Booking-date';
                        array_splice($row, 1, 0, ['Value-date']);
                    } elseif (count($row) > 1) {
                        array_splice($row, 1, 0, [$row[0] === '2035-01-02' ? $value : '']);
                    }
                }
                unset($row);
            }
            unset($pageRows);
        }
        return new PdfExtraction(["Trade Republic Statement", "Statement"], array_map($page, $rows));
    }

    public function test_positioned_broker_cash_preserves_trade_action_and_fractional_quantity(): void
    {
        $result = (new TradeRepublicStatementParser())->parse($this->layout());
        $movements = $result->fields['statement']->movements;
        $this->assertTrue($result->fields['validation']->balances());
        $this->assertCount(3, $movements);
        $this->assertSame('investment_trade', $movements[0]->kind);
        $this->assertSame('savings_plan', $movements[0]->tradeAction);
        $this->assertSame('0.125', $movements[0]->quantity);
        $this->assertSame('Synthetic trade wrapped detail', $movements[0]->description);
        $this->assertSame('money_market_buy', $movements[1]->tradeAction);
        $this->assertSame('interest', $movements[2]->kind);
        $this->assertNull($movements[0]->valueDate);
        $this->assertSame(8, $movements[0]->row);
        $this->assertSame([1, 2], array_column($movements[0]->sourceRows, 'page'));
        $this->assertSame([8, 2], array_column($movements[0]->sourceRows, 'row'));
        $this->assertSame(3, $movements[1]->row);
    }

    public function test_explicit_dual_date_geometry_preserves_cross_month_and_null(): void
    {
        $result = (new TradeRepublicStatementParser())->parse($this->layout(dual: true));
        $movements = $result->fields['statement']->movements;
        $this->assertTrue($result->fields['validation']->balances());
        $this->assertSame('0.4.0', $result->parserVersion);
        $this->assertSame('2035-01-02', $movements[0]->bookingDate);
        $this->assertSame('2035-02-01', $movements[0]->valueDate);
        $this->assertNull($movements[1]->valueDate);
        $this->assertNull($movements[2]->valueDate);
        $this->assertSame(-500, $movements[0]->amountMinor);
        $this->assertSame('Synthetic trade wrapped detail', $movements[0]->description);
        $this->assertSame([1, 2], array_column($movements[0]->sourceRows, 'page'));
        $this->assertSame([8, 2], array_column($movements[0]->sourceRows, 'row'));
    }

    public function test_dual_date_invalid_or_ambiguous_value_is_rejected(): void
    {
        foreach (['2035-02-30', '02/03/35', '2035-02'] as $date) {
            try {
                (new TradeRepublicStatementParser())->parse($this->layout(dual: true, value: $date));
                $this->fail('Invalid value date accepted.');
            } catch (\InvalidArgumentException $e) {
                $this->assertSame('Invalid statement date.', $e->getMessage());
            }
        }
    }

    public function test_mixed_positioned_header_versions_are_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Conflicting broker layouts.');
        (new TradeRepublicStatementParser())->parse($this->layout(dual: true, mixed: true));
    }

    public function test_running_balance_mismatch_requires_review(): void
    {
        $result = (new TradeRepublicStatementParser())->parse($this->layout(true));
        $this->assertContains('running_balance_mismatch:1', $result->warnings);
        $this->assertFalse($result->fields['validation']->balances());
    }

    public function test_custody_is_not_silently_treated_as_cash(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new TradeRepublicStatementParser())->parse($this->layout(false, true));
    }
}
