<?php

namespace App\Services\FinancialPlanning;

use InvalidArgumentException;

/**
 * Currency-consistent snapshot for cash, remunerated accounts, securities,
 * and recurring buy plans. Uses user-supplied valuations, never forecasts prices.
 */
final class PortfolioSnapshotService
{
    public function summarize(array $positions, array $savingsPlans = [], int $minimumReserveCents = 0): array
    {
        if ($minimumReserveCents < 0) {
            throw new InvalidArgumentException('Invalid reserve');
        }
        $balances = ['physical_cash_cents'=>0,'remunerated_cash_cents'=>0,
            'other_cash_cents'=>0,'investments_cents'=>0];
        $grossYearlyInterest = 0;
        foreach ($positions as $p) {
            $type = $p['type'] ?? null;
            $value = $p['value_cents'] ?? null;
            if (!in_array($type, ['physical_cash','remunerated_cash','other_cash','investment'], true) ||
                !is_int($value) || $value < 0 || ($p['currency'] ?? null) !== 'EUR') {
                throw new InvalidArgumentException('Invalid position or mixed currency');
            }
            $key = $type === 'investment' ? 'investments_cents' : $type.'_cents';
            $balances[$key] += $value;
            if ($type === 'remunerated_cash') {
                $bps = $p['annual_gross_rate_bps'] ?? null;
                if (!is_int($bps) || $bps < 0 || $bps > 10000) {
                    throw new InvalidArgumentException('Invalid remunerated cash rate');
                }
                $grossYearlyInterest += $value * $bps / 10000;
            }
        }
        $planAmount = 0;
        foreach ($savingsPlans as $plan) {
            if (($plan['currency'] ?? null) !== 'EUR' ||
                ($plan['frequency'] ?? null) !== 'monthly' ||
                !is_int($plan['amount_cents'] ?? null) || $plan['amount_cents'] < 0) {
                throw new InvalidArgumentException('Invalid savings plan');
            }
            $planAmount += $plan['amount_cents'];
        }
        $liquid = $balances['physical_cash_cents'] + $balances['remunerated_cash_cents'] + $balances['other_cash_cents'];
        $total = $liquid + $balances['investments_cents'];
        return [
            ...$balances,
            'liquidity_cents' => $liquid,
            'portfolio_total_cents' => $total,
            'reserve_excess_cents' => $liquid - $minimumReserveCents,
            'minimum_reserve_satisfied' => $liquid >= $minimumReserveCents,
            'annual_gross_remuneration_estimate_cents' => (int) round($grossYearlyInterest),
            'monthly_investment_contributions_cents' => $planAmount,
            'annual_investment_contributions_cents' => $planAmount * 12,
            'monthly_contributions_included_in_savings_unknown' => true,
            'notes' => ['Values are supplied valuations, not fetched quotes',
                'Interest estimate assumes unchanged balance and rates',
                'PAC is a transfer of existing wealth, not new income'],
        ];
    }
}
