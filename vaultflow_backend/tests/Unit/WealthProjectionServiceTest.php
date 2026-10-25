<?php

namespace Tests\Unit;

use App\Services\FinancialPlanning\WealthProjectionService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class WealthProjectionServiceTest extends TestCase
{
    private function input(): array
    {
        return [
            'opening_liquidity_cents' => 0, 'monthly_savings_cents' => 120000,
            'monthly_cost_reduction_cents' => 0, 'minimum_liquidity_cents' => 0,
            'months' => 120, 'annual_gross_rate_bps' => 200,
            'interest_tax_bps' => 0, 'annual_fees_cents' => 0,
            'goal_cents' => 10000000,
        ];
    }

    public function test_matches_independent_monthly_compounding_formula(): void
    {
        $result = (new WealthProjectionService())->project($this->input());
        $factor = 1 + 0.02 / 12;
        $reference = 1200 * (pow($factor, 120) - 1) / ($factor - 1);
        self::assertEqualsWithDelta($reference, $result['ending_liquidity_cents'] / 100, 1);
        self::assertSame(79, $result['goal_reached_month']);
    }

    public function test_tax_and_expense_reduction_are_separate(): void
    {
        $model = new WealthProjectionService();
        $gross = $model->project($this->input());
        $net = $model->project([...$this->input(), 'interest_tax_bps' => 2600]);
        $saved = $model->project([...$this->input(), 'monthly_cost_reduction_cents' => 10000]);
        self::assertLessThan($gross['ending_liquidity_cents'], $net['ending_liquidity_cents']);
        self::assertSame(1200000, $saved['total_contributions_cents'] - $gross['total_contributions_cents']);
        self::assertGreaterThan($gross['ending_liquidity_cents'], $saved['ending_liquidity_cents']);
    }

    public function test_floor_is_checked_at_opening(): void
    {
        $result = (new WealthProjectionService())->project([
            ...$this->input(), 'minimum_liquidity_cents' => 1000000, 'months' => 2
        ]);
        self::assertSame(0, $result['first_reserve_breach_month']);
    }

    public function test_zero_interest_is_just_deposits(): void
    {
        $result = (new WealthProjectionService())->project([
            ...$this->input(), 'annual_gross_rate_bps' => 0, 'months' => 12
        ]);
        self::assertSame(1440000, $result['ending_liquidity_cents']);
    }

    public function test_tax_rate_over_100_percent_fails(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new WealthProjectionService())->project([
            ...$this->input(), 'interest_tax_bps' => 10001
        ]);
    }
}
