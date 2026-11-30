<?php

declare(strict_types=1);

namespace App\Trading\Application\Backtesting;

use App\Trading\Domain\Risk\RiskGate;
use App\Trading\Domain\Strategies\MovingAverageTrendStrategy;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Internally generated, prefix-only moving-average signals on declared data.
 * No external signal, live execution, source authentication or eligibility.
 */
final class GeneratedTrendBacktest
{
    public const RECEIPT_VERSION = 1;

    public function run(array $evidence, array $schedule, DateTimeImmutable $recordedCutoff,
        int $fastWindow, int $slowWindow, int $startingCashCents, int $commissionCents, array $policy): array
    {
        if ($fastWindow < 1 || $slowWindow <= $fastWindow || $slowWindow > 1000) {
            throw new InvalidArgumentException('Invalid moving average windows');
        }
        (new RiskGate())->validatePolicy($policy);
        $validator = new DeclaredBacktestSnapshot();
        $series = $validator->prefixes($evidence, $recordedCutoff);
        $last = count($series['bars']) - 1;
        $expected = $slowWindow - 1 < $last ? range($slowWindow - 1, $last - 1) : [];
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
        $closes = (static function () use ($series, $last): \Generator {
            for ($i = 0; $i < $last; $i++) {
                yield $i => $series['bars'][$i]['close_cents'];
            }
        })();
        foreach ((new MovingAverageTrendStrategy())->generateIncrementally($closes, $fastWindow, $slowWindow) as $index => $signal) {
            $planned[$index]['signal'] = $signal;
        }
        $result = (new DailyBarBacktester())->runPointInTimeDiagnostic($evidence, $planned, $recordedCutoff,
            $startingCashCents, $commissionCents, $policy);
        $result['signal_generation'] = 'internal_declared_prefix_only';
        $result['algorithm_version'] = MovingAverageTrendStrategy::ALGORITHM_VERSION;
        $result['generated_signals'] = [];
        foreach ($planned as $index => $signal) {
            $result['generated_signals'][$index] = ['signal' => $signal['signal'],
                'prefix_digest' => $signal['prefix_digest'],
                'cutoff' => self::stamp($signal['cutoff']), 'valid_until' => self::stamp($signal['valid_until'])];
        }
        $result['run_input_digest'] = hash('sha256', json_encode([
            'schema' => self::RECEIPT_VERSION, 'algorithm' => $result['algorithm_version'],
            'snapshot' => $result['snapshot_digest'], 'fast' => $fastWindow, 'slow' => $slowWindow,
            'starting_cash_cents' => $startingCashCents, 'commission_cents' => $commissionCents,
            'policy' => ['enabled' => ($policy['enabled'] ?? false) === true,
                'minimum_reserve_cents' => $policy['minimum_reserve_cents'],
                'max_total_exposure_bps' => $policy['max_total_exposure_bps']],
        ], JSON_THROW_ON_ERROR));
        $result['limitations'][] = 'declared_schedule_and_source_not_authenticated';

        return $result;
    }

    private static function stamp(DateTimeImmutable $date): string
    {
        return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.u\Z');
    }
}
