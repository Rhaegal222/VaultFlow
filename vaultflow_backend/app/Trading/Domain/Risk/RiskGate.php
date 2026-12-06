<?php

namespace App\Trading\Domain\Risk;

use InvalidArgumentException;

/**
 * Fail-closed pre-trade risk gate for backtest/paper modes.
 * All monetary amounts are integer cents; percentages are integer basis points.
 */
final class RiskGate
{
    /**
     * Only for retrospective simulations on declared data. The ordinary gate
     * is still denied; this result cannot authorize a paper or live order.
     */
    public function assessDiagnosticBacktest(array $account, array $order, array $policy): array
    {
        if (($order['mode'] ?? null) !== 'BACKTEST') {
            throw new InvalidArgumentException('Diagnostic simulation requires BACKTEST mode.');
        }
        $order['instrument_verified'] = false;
        $order['market_data_fresh'] = false;
        $decision = $this->assess($account, $order, $policy);
        $constraints = array_values(array_diff($decision['reasons'], ['instrument_unverified', 'market_data_stale']));

        return ['simulation_allowed' => $constraints === [], 'reasons' => $constraints,
            'risk_gate_authorized' => false, 'evidence_reasons' => $decision['reasons']];
    }

    public function assess(array $account, array $order, array $policy): array
    {
        foreach (['equity_cents', 'liquid_reserve_cents', 'current_exposure_cents'] as $key) {
            if (!isset($account[$key]) || !is_int($account[$key]) || $account[$key] < 0) {
                throw new InvalidArgumentException("Invalid account {$key}");
            }
        }
        foreach (['notional_cents', 'cash_required_cents'] as $key) {
            if (!isset($order[$key]) || !is_int($order[$key]) || $order[$key] < 0) {
                throw new InvalidArgumentException("Invalid order {$key}");
            }
        }
        $this->validatePolicy($policy);

        $reasons = [];

        if (($policy['enabled'] ?? false) !== true) {
            $reasons[] = 'policy_not_enabled';
        }
        if (($order['mode'] ?? null) !== 'BACKTEST' && ($order['mode'] ?? null) !== 'PAPER') {
            $reasons[] = 'live_execution_disabled';
        }
        if (($order['instrument_verified'] ?? false) !== true) {
            $reasons[] = 'instrument_unverified';
        }
        if (($order['market_data_fresh'] ?? false) !== true) {
            $reasons[] = 'market_data_stale';
        }
        if ($account['liquid_reserve_cents'] - $order['cash_required_cents'] < $policy['minimum_reserve_cents']) {
            $reasons[] = 'liquidity_floor_violation';
        }
        // Split the quotient and remainder before multiplying; both terms and
        // their sum fit because the validated exposure limit is at most 100%.
        $equity = $account['equity_cents'];
        $bps = $policy['max_total_exposure_bps'];
        $maxExposure = intdiv($equity, 10000) * $bps + intdiv(($equity % 10000) * $bps, 10000);
        $current = $account['current_exposure_cents'];
        if ($current > $maxExposure || $order['notional_cents'] > $maxExposure - $current) {
            $reasons[] = 'exposure_limit_violation';
        }
        return ['allowed' => $reasons === [], 'reasons' => $reasons];
    }

    /** Validate even when a simulation has no orders. */
    public function validatePolicy(array $policy): void
    {
        foreach (['minimum_reserve_cents', 'max_total_exposure_bps'] as $key) {
            if (!isset($policy[$key]) || !is_int($policy[$key]) || $policy[$key] < 0) {
                throw new InvalidArgumentException("Invalid policy {$key}");
            }
        }
        if ($policy['max_total_exposure_bps'] > 10000) {
            throw new InvalidArgumentException('Exposure limit must not exceed 100% in this no-leverage gate');
        }
    }
}
