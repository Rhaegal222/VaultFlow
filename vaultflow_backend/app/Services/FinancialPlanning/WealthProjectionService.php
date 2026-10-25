<?php

namespace App\Services\FinancialPlanning;

use InvalidArgumentException;

/** Fixed-rate educational forecast; money stored in integer euro cents. */
final class WealthProjectionService
{
    public function project(array $scenario): array
    {
        $required = ['opening_liquidity_cents', 'monthly_savings_cents', 'monthly_cost_reduction_cents',
            'minimum_liquidity_cents', 'months', 'annual_gross_rate_bps',
            'interest_tax_bps', 'annual_fees_cents'];
        foreach ($required as $key) {
            if (!isset($scenario[$key]) || !is_int($scenario[$key]) || $scenario[$key] < 0) {
                throw new InvalidArgumentException("Invalid {$key}");
            }
        }
        $opening = $scenario['opening_liquidity_cents'];
        $monthlySavings = $scenario['monthly_savings_cents'];
        $costSavings = $scenario['monthly_cost_reduction_cents'];
        $floor = $scenario['minimum_liquidity_cents'];
        $months = $scenario['months'];
        $grossRate = $scenario['annual_gross_rate_bps'];
        $taxBps = $scenario['interest_tax_bps'];
        $yearlyFees = $scenario['annual_fees_cents'];
        if ($months > 600 || $grossRate > 10000 || $taxBps > 10000) {
            throw new InvalidArgumentException('Unsupported horizon or rate');
        }
        $goal = $scenario['goal_cents'] ?? null;
        if ($goal !== null && (!is_int($goal) || $goal < 0)) {
            throw new InvalidArgumentException('Invalid goal');
        }
        $balance = $opening;
        $minimumObserved = $opening;
        $firstBreach = $balance < $floor ? 0 : null;
        $goalMonth = $goal !== null && $balance >= $goal ? 0 : null;
        $totalContributions = $totalNetInterest = $totalFees = 0;
        $timeline = [];
        for ($month = 1; $month <= $months; $month++) {
            // Rate is nominal annual, credited monthly on opening balance.
            // Savings and avoided expenses are deposited at the END of month.
            $interestGross = (int) round($balance * $grossRate / 120000);
            $tax = (int) round($interestGross * $taxBps / 10000);
            $interestNet = $interestGross - $tax;
            $fee = $month % 12 === 0 ? $yearlyFees : 0;
            $contribution = $monthlySavings + $costSavings;
            $balance += $interestNet + $contribution - $fee;
            $totalContributions += $contribution;
            $totalNetInterest += $interestNet;
            $totalFees += $fee;
            $minimumObserved = min($minimumObserved, $balance);
            if ($firstBreach === null && $balance < $floor) $firstBreach = $month;
            if ($goal !== null && $goalMonth === null && $balance >= $goal) $goalMonth = $month;
            $timeline[] = ['month' => $month, 'balance_cents' => $balance,
                'interest_net_cents' => $interestNet, 'contributions_cents' => $contribution,
                'fees_cents' => $fee];
        }
        return [
            'ending_liquidity_cents' => $balance,
            'total_contributions_cents' => $totalContributions,
            'total_net_interest_cents' => $totalNetInterest,
            'total_fees_cents' => $totalFees,
            'minimum_observed_liquidity_cents' => $minimumObserved,
            'first_reserve_breach_month' => $firstBreach,
            'goal_reached_month' => $goalMonth,
            'timeline' => $timeline,
            'assumptions' => [
                'rate_type' => 'annual_nominal_fixed',
                'compounding' => 'monthly',
                'deposit_timing' => 'end_of_month',
                'interest_tax_timing' => 'monthly',
                'annual_fees_timing' => 'year_end',
                'not_a_guaranteed_return' => true,
            ],
        ];
    }
}
