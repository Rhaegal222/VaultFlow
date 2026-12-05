<?php

declare(strict_types=1);

namespace App\Trading\Application\Backtesting;

use App\Trading\Domain\TradingIntegerMath;
use DateTimeImmutable;
use LogicException;

/**
 * Diagnostic performance on an internally generated single-instrument long-only run.
 * No external performance/receipt input, no valuation or financial authority.
 * Cents are integers; ratios are exact decimal-string numerator/denominator pairs.
 */
final class BacktestPerformanceEvaluator
{
    public const VERSION = 'daily-close-performance-v1';

    public function run(array $evidence, array $schedule, DateTimeImmutable $recordedCutoff,
        string $strategyVersion, array $parameters, int $startingCashCents, int $commissionCents, array $policy): array
    {
        $run = (new GeneratedStrategyBacktest())->run($evidence, $schedule, $recordedCutoff,
            $strategyVersion, $parameters, $startingCashCents, $commissionCents, $policy);
        $cash = $peak = $startingCashCents;
        $shares = $basis = $fees = $realized = $investedCloses = 0;
        $drawdown = $maxExposure = null;
        $fillIndex = 0;
        $peakDate = $evidence[0]['date'];
        $drawdownDates = null;
        foreach ($evidence as $index => $bar) {
            $fill = $run['fills'][$fillIndex] ?? null;
            if ($fill !== null && $fill['date'] === $bar['date']) {
                $gross = TradingIntegerMath::multiply($fill['quantity'], $fill['price_cents']);
                $fees = TradingIntegerMath::add($fees, $commissionCents);
                if ($fill['side'] === 'BUY' && $shares === 0) {
                    $basis = TradingIntegerMath::add($gross, $commissionCents);
                    if ($basis > $cash) {
                        throw new LogicException('Diagnostic fill exceeds cash.');
                    }
                    $cash -= $basis;
                    $shares = $fill['quantity'];
                } elseif ($fill['side'] === 'SELL' && $shares > 0 && $fill['quantity'] === $shares) {
                    if ($gross >= $commissionCents) {
                        $cash = TradingIntegerMath::add($cash, $gross - $commissionCents);
                    } else {
                        $shortfall = $commissionCents - $gross;
                        if ($shortfall > $cash) {
                            throw new LogicException('Diagnostic sale exceeds cash.');
                        }
                        $cash -= $shortfall;
                    }
                    $realized = $cash - $startingCashCents;
                    $shares = $basis = 0;
                } else {
                    throw new LogicException('Unexpected diagnostic fill.');
                }
                $fillIndex++;
            }
            $marketValue = TradingIntegerMath::multiply($shares, $bar['close_cents']);
            $equity = TradingIntegerMath::add($cash, $marketValue);
            if ($run['equity_curve'][$index] !== ['date' => $bar['date'], 'equity_cents' => $equity]) {
                throw new LogicException('Diagnostic equity replay mismatch.');
            }
            if ($shares > 0) {
                $investedCloses++;
            }
            if ($equity > 0 && ($maxExposure === null || self::greater($marketValue, $equity, ...$maxExposure))) {
                $maxExposure = [$marketValue, $equity];
            }
            if ($equity > $peak) {
                $peak = $equity;
                $peakDate = $bar['date'];
            }
            if ($peak > 0 && ($drawdown === null || self::greater($peak - $equity, $peak, ...$drawdown))) {
                $drawdown = [$peak - $equity, $peak];
                $drawdownDates = ['peak_date' => $peakDate, 'trough_date' => $bar['date']];
            }
        }
        if ($fillIndex !== count($run['fills']) || $cash !== $run['ending_cash_cents']
            || $shares !== $run['ending_shares'] || $equity !== $run['ending_equity_cents']) {
            throw new LogicException('Diagnostic terminal replay mismatch.');
        }
        $net = $equity - $startingCashCents;
        $unrealized = $marketValue - $basis;
        // Realized + unrealized equals net by construction, including entry fees in open basis.
        $metrics = [
            'version' => self::VERSION,
            'starting_cash_cents' => $startingCashCents,
            'ending_equity_cents' => $equity,
            'net_pnl_cents' => $net,
            'realized_net_pnl_cents' => $realized,
            'unrealized_net_pnl_cents' => $unrealized,
            'paid_commissions_cents' => $fees,
            'open_cost_basis_cents' => $basis,
            'ending_market_value_cents' => $marketValue,
            'net_return' => self::ratio($net, $startingCashCents),
            'maximum_close_drawdown' => $drawdown === null ? null : self::ratio(...$drawdown),
            'drawdown_dates' => $drawdownDates,
            'maximum_close_exposure' => $maxExposure === null ? null : self::ratio(...$maxExposure),
            'invested_closes' => $investedCloses,
            'observed_closes' => count($evidence),
            'fill_count' => $fillIndex,
            'benchmark' => [
                'version' => 'nominal-unremunerated-cash-v1',
                'starting_cash_cents' => $startingCashCents,
                'ending_equity_cents' => $startingCashCents,
                'net_pnl_cents' => 0,
                'net_return' => self::ratio(0, $startingCashCents),
                'excess_pnl_cents' => $net,
                'excess_return' => self::ratio($net, $startingCashCents),
            ],
            'qualified' => false,
            'execution_authority' => false,
            'limitations' => ['declared_unverified_source', 'daily_close_only_not_intraday_risk',
                'no_tax_dividends_interest_slippage_or_corporate_actions', 'not_annualized',
                'unrealized_excludes_future_exit_costs', 'nominal_cash_benchmark_not_investment_recommendation'],
        ];

        return ['run' => $run, 'metrics' => $metrics, 'evaluation_digest' => hash('sha256', json_encode([
            'version' => self::VERSION, 'run_input_digest' => $run['run_input_digest'], 'metrics' => $metrics,
        ], JSON_THROW_ON_ERROR))];
    }

    private static function ratio(int $numerator, int $denominator): ?array
    {
        return $denominator === 0 ? null : ['numerator' => (string) $numerator, 'denominator' => (string) $denominator];
    }

    /** Compare nonnegative fractions by Euclidean quotients, never cross-multiply. */
    private static function greater(int $a, int $b, int $c, int $d): bool
    {
        $reversed = false;
        while (true) {
            $q = intdiv($a, $b);
            $r = intdiv($c, $d);
            if ($q !== $r) {
                return $reversed ? $q < $r : $q > $r;
            }
            $a %= $b;
            $c %= $d;
            if ($a === 0 || $c === 0) {
                return $reversed ? $a < $c : $a > $c;
            }
            [$a, $b, $c, $d] = [$b, $a, $d, $c];
            $reversed = ! $reversed;
        }
    }
}
