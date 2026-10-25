<?php

namespace App\Services\FinancialPlanning\Arbitrage;

use InvalidArgumentException;

/** Stress a baseline dated cash-flow scenario with disclosed deterministic shocks. */
final class StressTestEngine
{
    public function evaluate(array $baseFlows, int $initialLiquidityCents, int $floorCents, array $shockCases): array
    {
        if ($initialLiquidityCents < 0 || $floorCents < 0) {
            throw new InvalidArgumentException('Negative liquidity not accepted');
        }
        $results = [];
        foreach ($shockCases as $name => $case) {
            $outflows = $case['additional_outflows_cents'] ?? [];
            $missedIncome = $case['missed_inflows_cents'] ?? [];
            $balance = $initialLiquidityCents;
            $min = $balance;
            $breach = $balance < $floorCents ? 0 : null;
            foreach ($baseFlows as $period => $flow) {
                if (!is_int($flow) || !is_int($period) || $period < 1) {
                    throw new InvalidArgumentException('Flows must use positive integer periods and signed cents');
                }
                $extra = $outflows[$period] ?? 0;
                $missed = $missedIncome[$period] ?? 0;
                if (!is_int($extra) || $extra < 0 || !is_int($missed) || $missed < 0) {
                    throw new InvalidArgumentException('Invalid shock amounts');
                }
                $balance += $flow - $extra - $missed;
                $min = min($min, $balance);
                if ($breach === null && $balance < $floorCents) {
                    $breach = $period;
                }
            }
            $results[(string) $name] = [
                'ending_liquidity_cents' => $balance,
                'minimum_liquidity_cents' => $min,
                'first_breach_period' => $breach,
                'passes_liquidity_floor' => $breach === null,
            ];
        }
        return $results;
    }
}
