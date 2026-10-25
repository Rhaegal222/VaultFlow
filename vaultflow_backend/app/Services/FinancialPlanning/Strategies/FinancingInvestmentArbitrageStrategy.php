<?php

namespace App\Services\FinancialPlanning\Strategies;

use InvalidArgumentException;

/**
 * Evaluate the incremental decision "borrow and keep owned capital invested"
 * versus "pay with owned capital". Both strategies acquire the SAME real asset.
 *
 * Cash flows are integer euro cents; all offsets refer to forecast months.
 * The investment can default, and future investment proceeds are NEVER booked
 * as available liquidity before their specified settlement month.
 */
final class FinancingInvestmentArbitrageStrategy implements FinancialStrategy
{
    public function key(): string
    {
        return 'financing_investment_arbitrage';
    }

    public function evaluate(array $scenario): array
    {
        $initial = $this->nonnegative($scenario, 'initial_liquidity_cents');
        $reserve = $this->nonnegative($scenario, 'minimum_liquidity_cents');
        $project = $this->nonnegative($scenario, 'project_cost_cents');
        $principal = $this->nonnegative($scenario, 'loan_principal_cents');
        $invested = $this->nonnegative($scenario, 'investment_cost_cents');
        $initialFees = $this->nonnegative($scenario, 'loan_upfront_fees_cents');
        $income = $this->nonnegative($scenario, 'monthly_income_cents');
        $expenses = $this->nonnegative($scenario, 'monthly_expenses_cents');
        $months = $this->nonnegative($scenario, 'months');

        if ($months < 1 || $months > 600 || $principal > $project) {
            throw new InvalidArgumentException('Unsupported horizon or loan exceeds project cost');
        }
        foreach (['loan_payments_cents', 'investment_proceeds_cents'] as $name) {
            if (!isset($scenario[$name]) || !is_array($scenario[$name])) {
                throw new InvalidArgumentException("Missing {$name} cash-flow array");
            }
        }
        $payments = $this->cashflows($scenario['loan_payments_cents'], $months);
        $proceeds = $this->cashflows($scenario['investment_proceeds_cents'], $months);
        $discountBps = $this->nonnegative($scenario, 'discount_rate_bps');
        if ($discountBps > 10000) {
            throw new InvalidArgumentException('Invalid discount rate');
        }
        $monthlyDiscount = pow(1 + $discountBps / 10000, 1 / 12) - 1;

        // The loan is earmarked for the identical project, never counted as
        // investable cash. Only the financing difference is available for investing.
        $cash = $initial - $project;
        $financed = $initial - ($project - $principal) - $invested - $initialFees;
        $cashMin = $cash;
        $financedMin = $financed;
        $cashBreach = $cash < $reserve ? 0 : null;
        $financedBreach = $financed < $reserve ? 0 : null;
        $incrementalNpv = $principal - $invested - $initialFees;
        $timeline = [];
        $netMonthly = $income - $expenses;

        for ($month = 1; $month <= $months; $month++) {
            $cash += $netMonthly;
            $financed += $netMonthly - ($payments[$month] ?? 0) + ($proceeds[$month] ?? 0);
            $cashMin = min($cashMin, $cash);
            $financedMin = min($financedMin, $financed);
            if ($cashBreach === null && $cash < $reserve) {
                $cashBreach = $month;
            }
            if ($financedBreach === null && $financed < $reserve) {
                $financedBreach = $month;
            }
            $incremental = ($proceeds[$month] ?? 0) - ($payments[$month] ?? 0);
            $incrementalNpv += $incremental / pow(1 + $monthlyDiscount, $month);
            $timeline[] = [
                'month' => $month,
                'cash_purchase_liquidity_cents' => $cash,
                'financed_invested_liquidity_cents' => $financed,
                'incremental_cash_flow_cents' => $incremental,
            ];
        }
        $nominalDifference = $financed - $cash;
        $positiveNpv = $incrementalNpv > 0;
        $flags = [];
        if ($financedBreach !== null) {
            $flags[] = 'minimum_liquidity_violated';
        }
        if ($cashBreach !== null) {
            $flags[] = 'cash_alternative_violates_reserve';
        }
        if (!$positiveNpv) {
            $flags[] = 'no_positive_incremental_npv';
        }
        if (($scenario['offer_confirmed'] ?? false) !== true) {
            $flags[] = 'financing_offer_unconfirmed';
        }
        if (($scenario['investment_cashflows_confirmed'] ?? false) !== true) {
            $flags[] = 'investment_cashflows_unconfirmed';
        }
        if (($scenario['financing_eligible'] ?? false) !== true) {
            $flags[] = 'financing_eligibility_unconfirmed';
        }

        return [
            'strategy' => $this->key(),
            'status' => !$flags ? 'passes_model_checks' : 'requires_review',
            'incremental_npv_cents' => (int) round($incrementalNpv),
            'nominal_end_difference_cents' => $nominalDifference,
            'cash_purchase_min_liquidity_cents' => $cashMin,
            'financed_min_liquidity_cents' => $financedMin,
            'cash_purchase_first_breach_month' => $cashBreach,
            'financed_first_breach_month' => $financedBreach,
            'flags' => $flags,
            'timeline' => $timeline,
            'note' => 'Model comparison, not risk-free arbitrage or investment advice. No default, rate, inflation or tax forecasts are inferred.',
        ];
    }

    private function nonnegative(array $data, string $key): int
    {
        $value = $data[$key] ?? null;
        if (!is_int($value) || $value < 0) {
            throw new InvalidArgumentException("{$key} must be non-negative integer");
        }
        return $value;
    }

    /** @return array<int,int> */
    private function cashflows(array $values, int $months): array
    {
        $result = [];
        foreach ($values as $month => $amount) {
            if (!is_int($month) || $month < 1 || $month > $months || !is_int($amount) || $amount < 0) {
                throw new InvalidArgumentException('Invalid cash flow month or amount');
            }
            $result[$month] = $amount;
        }
        return $result;
    }
}
