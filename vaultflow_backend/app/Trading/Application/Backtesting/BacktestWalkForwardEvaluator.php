<?php

declare(strict_types=1);

namespace App\Trading\Application\Backtesting;

use App\Trading\Domain\Strategies\DiagnosticStrategyRegistry;
use DateTimeImmutable;
use InvalidArgumentException;

/** Rolling fixed-configuration diagnostic holdouts, not an optimizer or a portfolio simulation. */
final class BacktestWalkForwardEvaluator
{
    public const VERSION = 'declared-rolling-holdout-v1';
    public const MAX_FOLDS = 16;
    public const MAX_PHASE_BARS = 8192;

    /**
     * The input is exactly one training window followed by N complete,
     * nonoverlapping holdouts. Training rolls by one holdout length.
     * Each fold supplies independently obtained expected calibration digest,
     * declared freeze and evaluation cutoff; no automatic digest generation.
     */
    public function run(array $evidence, array $schedule, int $trainingBars, int $holdoutBars,
        array $folds, string $strategyVersion, array $parameters, int $startingCashCents,
        int $commissionCents, array $policy): array
    {
        $strategy = (new DiagnosticStrategyRegistry())->resolve($strategyVersion, $parameters);
        $minimum = $strategy->firstDecisionIndex() + 2;
        $count = count($evidence);
        $n = count($folds);
        if (! array_is_list($evidence) || ! array_is_list($folds)
            || $n < 2 || $n > self::MAX_FOLDS
            || $trainingBars < $minimum || $holdoutBars < $minimum
            || $trainingBars > BacktestHoldoutEvaluator::MAX_TOTAL_BARS
            || $holdoutBars > BacktestHoldoutEvaluator::MAX_TOTAL_BARS
            || $trainingBars + $holdoutBars > BacktestHoldoutEvaluator::MAX_TOTAL_BARS
            || $count > BacktestHoldoutEvaluator::MAX_TOTAL_BARS
            || $count !== $trainingBars + $n * $holdoutBars
            || $n * ($trainingBars + $holdoutBars) > self::MAX_PHASE_BARS
            || count($schedule) !== $count - 1) {
            throw new InvalidArgumentException('Invalid walk-forward window or workload.');
        }
        ksort($schedule, SORT_NUMERIC);
        if (array_keys($schedule) !== range(0, $count - 2)) {
            throw new InvalidArgumentException('Incomplete walk-forward schedule.');
        }

        $previousCutoff = null;
        foreach ($folds as $fold) {
            if (! is_array($fold) || count($fold) !== 3
                || ! ($fold['freeze_at'] ?? null) instanceof DateTimeImmutable
                || ! ($fold['recorded_cutoff'] ?? null) instanceof DateTimeImmutable
                || ! is_string($fold['calibration_digest'] ?? null)
                || ! preg_match('/^[a-f0-9]{64}$/D', $fold['calibration_digest'])
                || $fold['freeze_at'] >= $fold['recorded_cutoff']
                || ($previousCutoff !== null && $previousCutoff > $fold['freeze_at'])) {
                throw new InvalidArgumentException('Invalid or overlapping fold cutoffs.');
            }
            $previousCutoff = $fold['recorded_cutoff'];
        }

        // Pin even the boundary slots unused by the independent phase simulators.
        $validator = new DeclaredBacktestSnapshot();
        $series = $validator->prefixes($evidence, $previousCutoff);
        $planned = [];
        $latestRecorded = null;
        foreach ($schedule as $i => $slot) {
            if (! is_array($slot) || count($slot) !== 2
                || ! ($slot['cutoff'] ?? null) instanceof DateTimeImmutable
                || ! ($slot['valid_until'] ?? null) instanceof DateTimeImmutable) {
                throw new InvalidArgumentException('Invalid walk-forward schedule slot.');
            }
            $recorded = $evidence[$i]['recorded_at'];
            $latestRecorded = $latestRecorded === null || $latestRecorded < $recorded ? $recorded : $latestRecorded;
            if ($latestRecorded > $slot['cutoff']) {
                throw new InvalidArgumentException('Declared prefix recorded after decision cutoff.');
            }
            $planned[$i] = ['signal' => 'HOLD', 'cutoff' => $slot['cutoff'],
                'valid_until' => $slot['valid_until'], 'prefix_digest' => $series['prefixes'][$i]];
        }
        $snapshot = $validator->inspect($evidence, $planned, $previousCutoff)['digest'];

        $evaluator = new BacktestHoldoutEvaluator();
        $results = [];
        $positive = $negative = $flat = 0;
        $worst = $best = null;
        foreach ($folds as $i => $fold) {
            $start = $i * $holdoutBars;
            $testStart = $start + $trainingBars;
            $result = $evaluator->evaluate(
                array_slice($evidence, $start, $trainingBars), array_slice($schedule, $start, $trainingBars - 1),
                $fold['freeze_at'], $strategyVersion, $strategy->parameters(), $startingCashCents,
                $commissionCents, $policy, $fold['calibration_digest'],
                array_slice($evidence, $testStart, $holdoutBars), array_slice($schedule, $testStart, $holdoutBars - 1),
                $fold['recorded_cutoff']
            );
            $pnl = $result['holdout']['metrics']['net_pnl_cents'];
            if ($pnl > 0) {
                $positive++;
            } elseif ($pnl < 0) {
                $negative++;
            } else {
                $flat++;
            }
            $worst = $worst === null ? $pnl : min($worst, $pnl);
            $best = $best === null ? $pnl : max($best, $pnl);
            $results[] = ['fold' => $i + 1, 'training_start_index' => $start,
                'holdout_start_index' => $testStart, 'result' => $result];
        }
        $report = [
            'version' => self::VERSION, 'snapshot_digest' => $snapshot,
            'training_bars' => $trainingBars, 'holdout_bars' => $holdoutBars,
            'strategy_version' => $strategyVersion, 'parameters' => $strategy->parameters(),
            'folds' => $results,
            'summary' => ['positive_folds' => $positive, 'negative_folds' => $negative, 'flat_folds' => $flat,
                'worst_fold_pnl_cents' => $worst, 'best_fold_pnl_cents' => $best],
            'qualified' => false, 'execution_authority' => false,
            'limitations' => ['fixed_configuration_not_reoptimized', 'declared_calibration_receipts_not_timestamp_attested',
                'holdout_prior_access_not_proven', 'rolling_training_may_include_previous_holdouts',
                'independent_flat_folds_no_compounding_or_aggregate_equity', 'not_statistical_independence_or_robustness',
                'declared_source_and_clock_not_authenticated', 'technical_bounds_not_production_capacity'],
        ];
        $report['walk_forward_digest'] = hash('sha256', json_encode($report, JSON_THROW_ON_ERROR));

        return $report;
    }
}
