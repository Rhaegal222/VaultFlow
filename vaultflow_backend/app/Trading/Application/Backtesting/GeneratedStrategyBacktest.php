<?php

declare(strict_types=1);

namespace App\Trading\Application\Backtesting;

use App\Trading\Domain\Risk\RiskGate;
use App\Trading\Domain\Strategies\DiagnosticStrategyRegistry;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Internally generated, prefix-only versioned strategy signals on declared data.
 * No external signal, live execution, source authentication or eligibility.
 */
final class GeneratedStrategyBacktest
{
    public const RECEIPT_VERSION = 2;

    public const ENGINE_VERSION = 'daily-bar-diagnostic-v1';

    public function run(array $evidence, array $schedule, DateTimeImmutable $recordedCutoff,
        string $strategyVersion, array $parameters, int $startingCashCents, int $commissionCents, array $policy): array
    {
        $strategy = (new DiagnosticStrategyRegistry())->resolve($strategyVersion, $parameters);
        (new RiskGate())->validatePolicy($policy);
        $validator = new DeclaredBacktestSnapshot();
        $series = $validator->prefixes($evidence, $recordedCutoff);
        $last = count($series['bars']) - 1;
        $first = $strategy->firstDecisionIndex();
        $expected = $first < $last ? range($first, $last - 1) : [];
        ksort($schedule, SORT_NUMERIC);
        if (array_keys($schedule) !== $expected) {
            throw new InvalidArgumentException('Incomplete or unexpected decision schedule.');
        }

        // Validate every planned decision before generation, including HOLD.
        $planned = [];
        foreach ($schedule as $index => $slot) {
            if (! is_array($slot) || count($slot) !== 2
                || ! ($slot['cutoff'] ?? null) instanceof DateTimeImmutable
                || ! ($slot['valid_until'] ?? null) instanceof DateTimeImmutable) {
                throw new InvalidArgumentException('Invalid decision schedule.');
            }
            $planned[$index] = ['signal' => 'HOLD', 'cutoff' => $slot['cutoff'],
                'valid_until' => $slot['valid_until'], 'prefix_digest' => $series['prefixes'][$index]];
        }
        $validator->inspect($evidence, $planned, $recordedCutoff);
        // Only feed closes, one at a time; the final bar is never a signal input.
        $consumed = 0;
        $closes = (static function () use ($series, $last, &$consumed): \Generator {
            for ($i = 0; $i < $last; $i++) {
                $consumed++;
                yield $i => $series['bars'][$i]['close_cents'];
            }
        })();
        $next = $first;
        foreach ($strategy->generate($closes) as $index => $signal) {
            if ($index !== $next || $consumed !== $index + 1 || ! isset($planned[$index])
                || ! in_array($signal, ['HOLD', 'ENTER_LONG', 'EXIT_LONG'], true)) {
                throw new InvalidArgumentException('Strategy violated diagnostic signal contract.');
            }
            $planned[$index]['signal'] = $signal;
            $next++;
        }
        if ($consumed !== $last || $next !== max($first, $last)) {
            throw new InvalidArgumentException('Strategy did not consume the complete decision sequence.');
        }
        $result = (new DailyBarBacktester())->runPointInTimeDiagnostic($evidence, $planned, $recordedCutoff,
            $startingCashCents, $commissionCents, $policy);
        $result['signal_generation'] = 'internal_declared_prefix_only';
        $result['algorithm_version'] = $strategy->version();
        $result['generated_signals'] = [];
        foreach ($planned as $index => $signal) {
            $result['generated_signals'][$index] = ['signal' => $signal['signal'],
                'prefix_digest' => $signal['prefix_digest'],
                'cutoff' => self::stamp($signal['cutoff']), 'valid_until' => self::stamp($signal['valid_until'])];
        }
        $result['run_input_digest'] = hash('sha256', json_encode([
            'schema' => self::RECEIPT_VERSION, 'algorithm' => $result['algorithm_version'],
            'engine' => self::ENGINE_VERSION, 'snapshot' => $result['snapshot_digest'], 'parameters' => $strategy->parameters(),
            'starting_cash_cents' => $startingCashCents, 'commission_cents' => $commissionCents,
            'policy' => ['enabled' => ($policy['enabled'] ?? false) === true,
                'minimum_reserve_cents' => $policy['minimum_reserve_cents'],
                'max_total_exposure_bps' => $policy['max_total_exposure_bps']],
        ], JSON_THROW_ON_ERROR));
        $result['limitations'][] = 'declared_schedule_and_source_not_authenticated';

        $result['receipt_version'] = self::RECEIPT_VERSION;
        $result['engine_version'] = self::ENGINE_VERSION;
        $result['strategy_parameters'] = $strategy->parameters();

        return $result;
    }

    private static function stamp(DateTimeImmutable $date): string
    {
        return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.u\Z');
    }
}
