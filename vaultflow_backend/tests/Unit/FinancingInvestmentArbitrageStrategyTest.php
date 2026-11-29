<?php

namespace Tests\Unit;

use App\Services\FinancialPlanning\Strategies\FinancialStrategy;
use App\Services\FinancialPlanning\Strategies\FinancingInvestmentArbitrageStrategy;
use App\Services\FinancialPlanning\Strategies\StrategyRegistry;
use PHPUnit\Framework\TestCase;
use InvalidArgumentException;

final class FinancingInvestmentArbitrageStrategyTest extends TestCase
{
    private function scenario(): array
    {
        return [
            'initial_liquidity_cents' => 10000000,
            'minimum_liquidity_cents' => 1000000,
            'project_cost_cents' => 4000000,
            'loan_principal_cents' => 4000000,
            'investment_cost_cents' => 4000000,
            'loan_upfront_fees_cents' => 0,
            'monthly_income_cents' => 150000,
            'monthly_expenses_cents' => 50000,
            'months' => 12,
            'loan_payments_cents' => array_fill_keys(range(1, 12), 350000),
            'investment_proceeds_cents' => [12 => 4500000],
            'discount_rate_bps' => 0,
            'offer_confirmed' => true,
            'investment_cashflows_confirmed' => true,
            'financing_eligible' => true,
        ];
    }

    public function test_strategy_registry_supports_future_strategies(): void
    {
        $registry = new StrategyRegistry([new FinancingInvestmentArbitrageStrategy()]);
        self::assertSame(['financing_investment_arbitrage'], $registry->keys());
        self::assertSame('passes_model_checks', $registry->evaluate('financing_investment_arbitrage', $this->scenario())['status']);
    }

    public function test_comparison_accounts_for_amortization_and_cashflows(): void
    {
        $result = (new FinancingInvestmentArbitrageStrategy())->evaluate($this->scenario());
        self::assertSame(300000, $result['incremental_npv_cents']);
        self::assertSame(300000, $result['nominal_end_difference_cents']);
    }

    public function test_reserve_failure_blocks_clean_pass_even_with_positive_npv(): void
    {
        $scenario = $this->scenario();
        $scenario['initial_liquidity_cents'] = 4800000;
        $result = (new FinancingInvestmentArbitrageStrategy())->evaluate($scenario);
        self::assertContains('minimum_liquidity_violated', $result['flags']);
        self::assertSame(0, $result['financed_first_breach_month']);
        self::assertSame('requires_review', $result['status']);
    }

    public function test_unverified_offer_is_not_reported_as_confirmed_opportunity(): void
    {
        $scenario = $this->scenario();
        $scenario['offer_confirmed'] = false;
        self::assertContains('financing_offer_unconfirmed', (new FinancingInvestmentArbitrageStrategy())->evaluate($scenario)['flags']);
    }

    public function test_financing_is_not_treated_as_free_cash(): void
    {
        $scenario = $this->scenario();
        $scenario['loan_principal_cents'] = 5000000;
        $this->expectException(InvalidArgumentException::class);
        (new FinancingInvestmentArbitrageStrategy())->evaluate($scenario);
    }

    public function test_unknown_strategy_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new StrategyRegistry([]))->evaluate('unknown', []);
    }
}
