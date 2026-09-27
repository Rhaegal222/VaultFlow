<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\FinancialGoal;
use App\Models\GoalScenario;

/**
 * Computes month-by-month projected balances for every scenario attached to a
 * financial goal, and works out the month (if any) each scenario first
 * reaches the goal's target amount.
 *
 * This is the reusable version of the "spreadsheet" that gets built by hand
 * for a big purchase decision: start from a known balance, apply each
 * scenario's monthly income/expenses plus any one-off costs, and see which
 * month the safety net is rebuilt above the target.
 */
readonly class GoalProjectionService
{
    public const DEFAULT_HORIZON_MONTHS = 12;

    /**
     * Project every scenario of a goal over the given horizon.
     *
     * @return array{
     *     goal: array{id: string, name: string, target_amount: float, starting_balance: float, target_date: ?string, horizon_months: int},
     *     scenarios: array<int, array>
     * }
     */
    public function projectGoal(FinancialGoal $goal, int $horizonMonths = self::DEFAULT_HORIZON_MONTHS): array
    {
        $horizonMonths = max(1, $horizonMonths);

        $scenarios = $goal->relationLoaded('scenarios') ? $goal->scenarios : $goal->scenarios()->get();

        return [
            'goal' => [
                'id' => $goal->id,
                'name' => $goal->name,
                'target_amount' => (float) $goal->target_amount,
                'starting_balance' => (float) $goal->starting_balance,
                'target_date' => $goal->target_date ? $goal->target_date->toDateString() : null,
                'horizon_months' => $horizonMonths,
            ],
            'scenarios' => $scenarios
                ->map(fn (GoalScenario $scenario) => $this->projectScenario($goal, $scenario, $horizonMonths))
                ->values()
                ->all(),
        ];
    }

    /**
     * Compute the month-by-month balance table for a single scenario.
     *
     * Month 0 is the starting snapshot (starting_balance plus any one-time
     * cost placed at month_offset 0, e.g. a down payment paid immediately).
     * From month 1 onward, each month accrues (monthly_income -
     * monthly_fixed_expenses) and then applies any one-time costs scheduled
     * for that month offset.
     */
    public function projectScenario(FinancialGoal $goal, GoalScenario $scenario, int $horizonMonths): array
    {
        $startingBalance = (float) $goal->starting_balance;
        $targetAmount = (float) $goal->target_amount;
        $netMonthly = (float) $scenario->monthly_income - (float) $scenario->monthly_fixed_expenses;
        $costsByMonth = $this->groupOneTimeCostsByMonth($scenario->one_time_costs ?? []);

        $months = [];
        $balance = $startingBalance;
        $crossingMonth = null;

        for ($month = 0; $month <= $horizonMonths; $month++) {
            if ($month === 0) {
                $balance += $this->sumCostsForMonth($costsByMonth, 0);
            } else {
                $balance += $netMonthly;
                $balance += $this->sumCostsForMonth($costsByMonth, $month);
            }

            $balance = round($balance, 2);

            $months[] = [
                'month' => $month,
                'balance' => $balance,
                'one_time_costs' => $costsByMonth[$month] ?? [],
            ];

            if ($crossingMonth === null && $this->hasCrossedTarget($startingBalance, $targetAmount, $balance)) {
                $crossingMonth = $month;
            }
        }

        return [
            'scenario_id' => $scenario->id,
            'scenario_name' => $scenario->name,
            'monthly_income' => (float) $scenario->monthly_income,
            'monthly_fixed_expenses' => (float) $scenario->monthly_fixed_expenses,
            'net_monthly' => round($netMonthly, 2),
            'months' => $months,
            'target_crossing_month' => $crossingMonth,
            'reaches_target' => $crossingMonth !== null,
        ];
    }

    /**
     * A scenario "crosses" the target the first month its balance reaches or
     * passes the target from whichever side the starting balance began on.
     * This covers both "refill the fund back above a threshold" goals
     * (starting below target, watching it climb) and "stay under a spending
     * cap" style goals (starting above, watching it come down), and treats a
     * goal that starts exactly at the target as already reached.
     */
    private function hasCrossedTarget(float $startingBalance, float $targetAmount, float $balance): bool
    {
        if ($startingBalance < $targetAmount) {
            return $balance >= $targetAmount;
        }

        if ($startingBalance > $targetAmount) {
            return $balance <= $targetAmount;
        }

        return true;
    }

    /**
     * @param  array<int, array{month_offset?: int, amount?: float, label?: string}>  $oneTimeCosts
     * @return array<int, array<int, array{amount: float, label: ?string}>>
     */
    private function groupOneTimeCostsByMonth(array $oneTimeCosts): array
    {
        $grouped = [];

        foreach ($oneTimeCosts as $cost) {
            $offset = (int) ($cost['month_offset'] ?? 0);
            $grouped[$offset][] = [
                'amount' => (float) ($cost['amount'] ?? 0),
                'label' => $cost['label'] ?? null,
            ];
        }

        return $grouped;
    }

    private function sumCostsForMonth(array $costsByMonth, int $month): float
    {
        return array_sum(array_column($costsByMonth[$month] ?? [], 'amount'));
    }
}
