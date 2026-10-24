<?php

namespace App\Services\FinancialPlanning;

use InvalidArgumentException;

/**
 * Pure, deterministic planning calculations. Monetary amounts are integer euro cents.
 * No user data, market data, network dependencies or persistence.
 */
final class FinancialScenarioService
{
    public function snapshot(array $accounts, array $receivables = []): array
    {
        $liquid = 0;
        $illiquid = 0;
        foreach ($accounts as $account) {
            $amount = $this->nonNegativeCents($account['balance_cents'] ?? null);
            if (($account['available'] ?? false) === true) {
                $liquid += $amount;
            } else {
                $illiquid += $amount;
            }
        }

        $claims = 0;
        foreach ($receivables as $receivable) {
            $claims += $this->nonNegativeCents($receivable['balance_cents'] ?? null);
        }

        return [
            'liquidity_cents' => $liquid,
            'unavailable_assets_cents' => $illiquid,
            'receivables_cents' => $claims,
            'financial_assets_cents' => $liquid + $illiquid + $claims,
        ];
    }

    /**
     * Simulate an immediate operation and monthly cash flows.
     * Income, expenses and payments are expressed in cents per month.
     * One-off costs are never counted as financed or available until actually paid/received.
     */
    public function assess(
        int $availableLiquidityCents,
        int $minimumLiquidityCents,
        int $upfrontCostCents,
        int $monthlyIncomeCents,
        int $monthlyExpensesCents,
        int $monthlyDebtServiceCents,
        int $months = 12,
        array $scheduledOutflowsCents = []
    ): array {
        foreach ([$availableLiquidityCents, $minimumLiquidityCents, $upfrontCostCents, $monthlyIncomeCents, $monthlyExpensesCents, $monthlyDebtServiceCents] as $value) {
            $this->nonNegativeCents($value);
        }
        if ($months < 0 || $months > 600) {
            throw new InvalidArgumentException('months must be between 0 and 600');
        }
        foreach ($scheduledOutflowsCents as $month => $amount) {
            if (!is_int($month) || $month < 1 || $month > $months) {
                throw new InvalidArgumentException('Scheduled outflow month is outside forecast');
            }
            $this->nonNegativeCents($amount);
        }

        $balance = $availableLiquidityCents - $upfrontCostCents;
        $minimumObserved = $balance;
        $monthlySurplus = $monthlyIncomeCents - $monthlyExpensesCents - $monthlyDebtServiceCents;
        $firstBreachMonth = $balance < $minimumLiquidityCents ? 0 : null;
        $timeline = [];

        for ($month = 1; $month <= $months; $month++) {
            $balance += $monthlySurplus - ($scheduledOutflowsCents[$month] ?? 0);
            $minimumObserved = min($minimumObserved, $balance);
            if ($firstBreachMonth === null && $balance < $minimumLiquidityCents) {
                $firstBreachMonth = $month;
            }
            $timeline[] = ['month' => $month, 'ending_liquidity_cents' => $balance];
        }

        return [
            'admissible_under_liquidity_rule' => $firstBreachMonth === null,
            'first_breach_month' => $firstBreachMonth,
            'minimum_liquidity_observed_cents' => $minimumObserved,
            'ending_liquidity_cents' => $balance,
            'monthly_surplus_cents' => $monthlySurplus,
            'timeline' => $timeline,
        ];
    }

    /** French amortisation; the rate is annual nominal, e.g. 3.5 for 3.5%. */
    public function fixedRateMortgage(int $principalCents, float $annualTanPercent, int $months): array
    {
        $this->nonNegativeCents($principalCents);
        if (!is_finite($annualTanPercent) || $annualTanPercent < 0 || $annualTanPercent > 100 || $months < 1 || $months > 600) {
            throw new InvalidArgumentException('Invalid mortgage rate or duration');
        }
        $periodicRate = $annualTanPercent / 1200;
        $payment = $periodicRate === 0.0
            ? $principalCents / $months
            : $principalCents * $periodicRate / (1 - pow(1 + $periodicRate, -$months));
        $paymentCents = (int) round($payment);
        $balance = $principalCents;
        $interestTotal = 0;
        $schedule = [];

        for ($month = 1; $month <= $months; $month++) {
            $interest = (int) round($balance * $periodicRate);
            $principalPaid = $month === $months ? $balance : min($balance, max(0, $paymentCents - $interest));
            $paid = $principalPaid + $interest;
            $balance -= $principalPaid;
            $interestTotal += $interest;
            $schedule[] = [
                'month' => $month,
                'payment_cents' => $paid,
                'interest_cents' => $interest,
                'principal_cents' => $principalPaid,
                'balance_cents' => $balance,
            ];
        }
        return [
            'regular_payment_cents' => $paymentCents,
            'total_interest_cents' => $interestTotal,
            'total_paid_cents' => $principalCents + $interestTotal,
            'schedule' => $schedule,
        ];
    }

    private function nonNegativeCents(mixed $value): int
    {
        if (!is_int($value) || $value < 0) {
            throw new InvalidArgumentException('Amount must be nonnegative integer cents');
        }
        return $value;
    }
}
