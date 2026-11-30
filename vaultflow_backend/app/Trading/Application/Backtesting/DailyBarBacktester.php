<?php

namespace App\Trading\Application\Backtesting;

use App\Trading\Domain\Risk\RiskGate;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Long-only, single-instrument daily bar simulator.
 * Signals generated at close i execute at OPEN i+1: no look-ahead fills.
 * Explicit OHLCV data in cents; flat commission per filled order.
 */
final class DailyBarBacktester
{
    /**
     * Legacy declared-data diagnostic. Historical fill mechanics are preserved;
     * this is not authenticated point-in-time or risk-gate-authorized evidence.
     */
    public function run(array $bars, array $signals, int $startingCashCents, int $commissionCents, array $policy): array
    {
        if ($startingCashCents < 0 || $commissionCents < 0 || count($bars) < 2) {
            throw new InvalidArgumentException('Invalid initial backtest inputs');
        }
        $previousDate = '';
        foreach ($bars as $bar) {
            $date = $bar['date'] ?? '';
            if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) ||
                !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4)) ||
                $date <= $previousDate || !isset($bar['open_cents'], $bar['close_cents']) ||
                !is_int($bar['open_cents']) || !is_int($bar['close_cents']) ||
                $bar['open_cents'] <= 0 || $bar['close_cents'] <= 0) {
                throw new InvalidArgumentException('Bars must be valid, unique, ordered, positive daily prices');
            }
            $previousDate = $date;
        }
        $cash = $startingCashCents;
        $shares = 0;
        $fills = [];
        $equity = [];
        $rejections = [];
        $gate = new RiskGate();
        foreach ($bars as $i => $bar) {
            $open = $bar['open_cents'];
            $priorSignal = $signals[$i - 1] ?? 'HOLD';
            if (!in_array($priorSignal, ['HOLD', 'ENTER_LONG', 'EXIT_LONG'], true)) {
                throw new InvalidArgumentException('Unsupported signal');
            }
            if ($priorSignal === 'ENTER_LONG' && $shares === 0) {
                $budget = max(0, $cash - ($policy['minimum_reserve_cents'] ?? $cash) - $commissionCents);
                $quantity = intdiv($budget, $open);
                if ($quantity > 0) {
                    $cost = $quantity * $open + $commissionCents;
                    $decision = $gate->assessDiagnosticBacktest(
                        ['equity_cents' => $cash, 'liquid_reserve_cents' => $cash, 'current_exposure_cents' => 0],
                        ['notional_cents' => $quantity * $open, 'cash_required_cents' => $cost,
                         'mode' => 'BACKTEST'],
                        $policy
                    );
                    if ($decision['simulation_allowed']) {
                        $cash -= $cost;
                        $shares = $quantity;
                        $fills[] = ['date' => $bar['date'], 'side' => 'BUY', 'quantity' => $shares, 'price_cents' => $open];
                    } else {
                        $rejections[] = ['date' => $bar['date'], 'reasons' => $decision['reasons']];
                    }
                }
            } elseif ($priorSignal === 'EXIT_LONG' && $shares > 0) {
                $cash += $shares * $open - $commissionCents;
                $fills[] = ['date' => $bar['date'], 'side' => 'SELL', 'quantity' => $shares, 'price_cents' => $open];
                $shares = 0;
            }
            $equity[] = ['date' => $bar['date'], 'equity_cents' => $cash + $shares * $bar['close_cents']];
        }
        return [
            'ending_cash_cents' => $cash,
            'ending_shares' => $shares,
            'ending_equity_cents' => $equity[count($equity) - 1]['equity_cents'],
            'fills' => $fills,
            'rejections' => $rejections,
            'equity_curve' => $equity,
            'mode' => 'BACKTEST',
            'evidence_status' => 'unverified_declared_data',
            'risk_gate_authorized' => false,
            'qualified' => false,
            'execution_authority' => false,
            'limitations' => ['no_slippage_or_market_impact', 'no_corporate_actions', 'single_instrument', 'long_only'],
        ];
    }

    /**
     * Validates declared lineage, prefix and temporal availability before using
     * the same diagnostic simulator. Does not authenticate a source or prove
     * that the signal was actually computed exclusively from the pinned prefix.
     */
    public function runPointInTimeDiagnostic(array $evidence, array $signalEvidence, DateTimeImmutable $recordedCutoff,
        int $startingCashCents, int $commissionCents, array $policy): array
    {
        $snapshot = (new DeclaredBacktestSnapshot())->inspect($evidence, $signalEvidence, $recordedCutoff);
        $result = $this->run($snapshot['bars'], $snapshot['signals'], $startingCashCents, $commissionCents, $policy);
        $result['evidence_status'] = 'declared_temporal_consistency';
        $result['snapshot_digest'] = $snapshot['digest'];
        $result['limitations'][] = 'declared_lineage_not_authenticated';
        $result['limitations'][] = 'retrospective_open_fill_not_an_executable_quote';

        return $result;
    }
}
