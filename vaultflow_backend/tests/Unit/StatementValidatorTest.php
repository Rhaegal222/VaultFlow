<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Documents\NormalizedStatement;
use App\Data\Documents\StatementMovement;
use App\Services\Documents\ExactMoney;
use App\Services\Documents\StatementValidator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class StatementValidatorTest extends TestCase
{
    private function statement(?int $opening = -500, ?int $closing = 100, ?int $credits = 1000, ?int $running = 500): NormalizedStatement
    {
        return new NormalizedStatement('EUR', '2031-01-01', '2031-01-31', $opening, $closing, $credits, 400, [
            new StatementMovement('2031-01-02', null, 1000, 'EUR', 'Synthetic credit', 1, 1, $running),
            new StatementMovement('2031-01-03', null, -200, 'EUR', 'Synthetic repeated debit', 1, 2, 300),
            new StatementMovement('2031-01-03', null, -200, 'EUR', 'Synthetic repeated debit', 1, 3, 100),
        ]);
    }

    public function test_exact_balancing_preserves_identical_legitimate_rows(): void
    {
        $result = (new StatementValidator())->validate($this->statement());
        $this->assertTrue($result->balances());
        $this->assertSame(400, $result->computedDebitsMinor);
    }

    public function test_correct_closing_does_not_hide_wrong_declared_total_or_running_balance(): void
    {
        $result = (new StatementValidator())->validate($this->statement(credits: 999, running: 499));
        $this->assertFalse($result->balances());
        $this->assertContains('credits_total_mismatch', $result->errors);
        $this->assertContains('running_balance_mismatch:0', $result->errors);
    }

    public function test_missing_opening_is_not_zero(): void
    {
        $result = (new StatementValidator())->validate($this->statement(opening: null));
        $this->assertFalse($result->balances());
        $this->assertNull($result->computedClosingMinor);
    }

    public function test_invalid_dates_and_currency_are_reported(): void
    {
        $statement = new NormalizedStatement('EUR', '2031-01-01', '2031-01-31', 0, 50, null, null, [
            new StatementMovement('2031-02-31', '2031-01-02', 50, 'USD', 'Synthetic row', 1, 1),
        ]);
        $result = (new StatementValidator())->validate($statement);
        $this->assertContains('invalid_date:0', $result->errors);
        $this->assertContains('invalid_movement:0', $result->errors);
    }

    public function test_booking_dates_must_not_regress_even_if_balance_matches(): void
    {
        $statement = new NormalizedStatement('EUR', '2031-01-01', '2031-01-31', 0, 0, 100, 100, [
            new StatementMovement('2031-01-03', null, 100, 'EUR', 'Synthetic credit', 1, 1),
            new StatementMovement('2031-01-02', null, -100, 'EUR', 'Synthetic debit', 1, 2),
        ]);
        $result = (new StatementValidator())->validate($statement);
        $this->assertFalse($result->balances());
        $this->assertContains('invalid_booking_order:1', $result->errors);
        $this->assertSame(0, $result->computedClosingMinor);
    }

    public function test_money_parsing_is_exact_and_locale_explicit(): void
    {
        $this->assertSame(-123456, ExactMoney::parse('-1.234,56', ','));
        $this->assertSame(123456, ExactMoney::parse('1,234.56', '.'));
        $this->assertSame(1234, ExactMoney::parse('1.234', '.', 3));
        $this->expectException(InvalidArgumentException::class);
        ExactMoney::parse('12,3', ',');
    }
}
