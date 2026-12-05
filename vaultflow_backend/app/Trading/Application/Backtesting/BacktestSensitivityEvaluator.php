<?php

declare(strict_types=1);

namespace App\Trading\Application\Backtesting;

use App\Trading\Domain\Strategies\DiagnosticStrategyRegistry;
use App\Trading\Domain\TradingIntegerMath;
use DateTimeImmutable;
use InvalidArgumentException;

/** Bounded, deterministic counterfactuals; neither optimizer nor probability model. */
final class BacktestSensitivityEvaluator
{
    public const VERSION = 'declared-sensitivity-v1';
    public const MAX_SCENARIOS = 16;
    public const MAX_BARS = 2048;

    /**
     * Full schedule covers every pre-final bar, including warmup; each exact
     * strategy version selects its own eligible subset. No caller-supplied signals.
     * Each scenario declares absolute fee, parameters and a persistent price
     * multiplier from an explicit index (10000 bps is unchanged).
     */
    public function run(array $evidence, array $schedule, DateTimeImmutable $recordedCutoff,
        string $strategyVersion, array $baselineParameters, int $startingCashCents,
        int $baselineCommissionCents, array $policy, array $scenarios): array
    {
        $count = count($evidence);
        if ($count < 2 || $count > self::MAX_BARS || ! array_is_list($scenarios)
            || count($scenarios) < 1 || count($scenarios) > self::MAX_SCENARIOS
            || count($schedule) !== $count - 1) {
            throw new InvalidArgumentException('Sensitivity workload outside supported bounds.');
        }
        ksort($schedule, SORT_NUMERIC);
        if (array_keys($schedule) !== range(0, $count - 2)) {
            throw new InvalidArgumentException('Sensitivity requires a complete decision schedule.');
        }
        $validator = new DeclaredBacktestSnapshot();
        $series = $validator->prefixes($evidence, $recordedCutoff);
        $planned = [];
        foreach ($schedule as $i => $slot) {
            if (! is_array($slot) || count($slot) !== 2
                || ! ($slot['cutoff'] ?? null) instanceof DateTimeImmutable
                || ! ($slot['valid_until'] ?? null) instanceof DateTimeImmutable) {
                throw new InvalidArgumentException('Invalid sensitivity decision schedule.');
            }
            $planned[$i] = ['signal' => 'HOLD', 'cutoff' => $slot['cutoff'],
                'valid_until' => $slot['valid_until'], 'prefix_digest' => $series['prefixes'][$i]];
        }
        $original = $validator->inspect($evidence, $planned, $recordedCutoff)['digest'];
        $registry = new DiagnosticStrategyRegistry();
        $baseline = $registry->resolve($strategyVersion, $baselineParameters);
        $definitions = [];
        foreach ($scenarios as $scenario) {
            if (! is_array($scenario) || count($scenario) !== 5
                || ! is_string($scenario['id'] ?? null)
                || ! preg_match('/^[a-z][a-z0-9_-]{0,63}$/D', $scenario['id'])
                || isset($definitions[$scenario['id']]) || $scenario['id'] === 'baseline'
                || ! is_array($scenario['parameters'] ?? null)
                || ! is_int($scenario['commission_cents'] ?? null) || $scenario['commission_cents'] < 0
                || ! is_int($scenario['shock_from_index'] ?? null)
                || $scenario['shock_from_index'] < 0 || $scenario['shock_from_index'] >= $count
                || ! is_int($scenario['price_multiplier_bps'] ?? null)
                || $scenario['price_multiplier_bps'] < 1 || $scenario['price_multiplier_bps'] > 20000) {
                throw new InvalidArgumentException('Invalid or duplicate sensitivity scenario.');
            }
            $strategy = $registry->resolve($strategyVersion, $scenario['parameters']);
            $definitions[$scenario['id']] = ['id' => $scenario['id'], 'parameters' => $strategy->parameters(),
                'commission_cents' => $scenario['commission_cents'], 'shock_from_index' => $scenario['shock_from_index'],
                'price_multiplier_bps' => $scenario['price_multiplier_bps']];
        }
        ksort($definitions, SORT_STRING);
        $evaluator = new BacktestPerformanceEvaluator();
        $evaluate = static function (array $rows, array $parameters, int $first, int $fee) use (
            $evaluator, $schedule, $recordedCutoff, $strategyVersion, $startingCashCents, $policy
        ): array {
            $result = $evaluator->run($rows, array_filter($schedule, static fn (int $i): bool => $i >= $first, ARRAY_FILTER_USE_KEY),
                $recordedCutoff, $strategyVersion, $parameters, $startingCashCents, $fee, $policy);

            return ['run_input_digest' => $result['run']['run_input_digest'],
                'evaluation_digest' => $result['evaluation_digest'], 'metrics' => $result['metrics']];
        };
        $base = $evaluate($evidence, $baseline->parameters(), $baseline->firstDecisionIndex(), $baselineCommissionCents);
        $results = [];
        foreach ($definitions as $definition) {
            $rows = $evidence;
            $factor = $definition['price_multiplier_bps'];
            if ($factor !== 10000) {
                foreach ($rows as $i => &$row) {
                    // Distinct counterfactual lineage, never a provider revision or observation.
                    $revision = hash('sha256', json_encode([$row['source'], $row['revision'], $row['date'],
                        $i >= $definition['shock_from_index'] ? $factor : 10000], JSON_THROW_ON_ERROR));
                    $row['source'] = 'counterfactual-sensitivity-v1';
                    $row['revision'] = $revision;
                    if ($i >= $definition['shock_from_index']) {
                        $row['open_cents'] = self::scale($row['open_cents'], $factor);
                        $row['close_cents'] = self::scale($row['close_cents'], $factor);
                    }
                }
                unset($row);
            }
            $strategy = $registry->resolve($strategyVersion, $definition['parameters']);
            $results[] = ['definition' => $definition, 'evidence_kind' => $factor === 10000
                ? 'original_declared' : 'synthetic_counterfactual'] + $evaluate($rows, $strategy->parameters(),
                    $strategy->firstDecisionIndex(), $definition['commission_cents']);
        }

        $result = ['version' => self::VERSION, 'original_snapshot_digest' => $original,
            'baseline' => $base, 'scenarios' => $results, 'qualified' => false, 'execution_authority' => false,
            'limitations' => ['deterministic_scenarios_not_probabilities', 'no_automatic_strategy_selection',
                'price_shock_persistent_from_declared_index', 'positive_prices_floor_to_integer_cents',
                'synthetic_timestamps_are_inherited_not_observed', 'no_intraday_slippage_or_market_impact',
                'no_production_capacity_claim']];
        $result['sensitivity_digest'] = hash('sha256', json_encode($result, JSON_THROW_ON_ERROR));

        return $result;
    }

    /** Exact floor without overflowing the intermediate product. */
    private static function scale(int $price, int $factor): int
    {
        $scaled = TradingIntegerMath::add(TradingIntegerMath::multiply(intdiv($price, 10000), $factor),
            intdiv(($price % 10000) * $factor, 10000));
        if ($scaled === 0) {
            throw new InvalidArgumentException('Counterfactual price below one cent.');
        }

        return $scaled;
    }
}
