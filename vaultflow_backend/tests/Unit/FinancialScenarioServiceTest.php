<?php

namespace Tests\Unit;

use App\Services\FinancialPlanning\FinancialScenarioService;
use PHPUnit\Framework\TestCase;

final class FinancialScenarioServiceTest extends TestCase
{
    private FinancialScenarioService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new FinancialScenarioService();
    }

    public function test_snapshot_excludes_receivables_and_locked_positions_from_liquidity(): void
    {
        $result = $this->service->snapshot([
            ['balance_cents' => 930000, 'available' => true],
            ['balance_cents' => 1350000, 'available' => true],
            ['balance_cents' => 2000000, 'available' => false],
        ], [['balance_cents' => 55000]]);
        self::assertSame(2280000, $result['liquidity_cents']);
        self::assertSame(55000, $result['receivables_cents']);
        self::assertSame(4335000, $result['financial_assets_cents']);
    }

    public function test_rule_is_checked_immediately_and_at_each_month(): void
    {
        $result = $this->service->assess(2280000, 1000000, 1300000, 185000, 65000, 0, 2);
        self::assertFalse($result['admissible_under_liquidity_rule']);
        self::assertSame(0, $result['first_breach_month']);
        self::assertSame(980000, $result['minimum_liquidity_observed_cents']);
    }

    public function test_future_expense_causes_later_breach(): void
    {
        $result = $this->service->assess(1500000, 1000000, 0, 120000, 60000, 0, 3, [2 => 700000]);
        self::assertSame(2, $result['first_breach_month']);
        self::assertSame(920000, $result['minimum_liquidity_observed_cents']);
    }

    public function test_zero_rate_mortgage_reimburses_only_capital(): void
    {
        $result = $this->service->fixedRateMortgage(1200000, 0, 12);
        self::assertSame(100000, $result['regular_payment_cents']);
        self::assertSame(0, $result['total_interest_cents']);
        self::assertSame(0, $result['schedule'][11]['balance_cents']);
    }

    public function test_fixed_rate_mortgage_closes_balance_and_separates_interest(): void
    {
        $result = $this->service->fixedRateMortgage(4000000, 3.5, 360);
        self::assertGreaterThan(17900, $result['regular_payment_cents']);
        self::assertLessThan(18100, $result['regular_payment_cents']);
        self::assertGreaterThan(0, $result['total_interest_cents']);
        self::assertSame(0, $result['schedule'][359]['balance_cents']);
        self::assertSame(4000000 + $result['total_interest_cents'], $result['total_paid_cents']);
    }
}
