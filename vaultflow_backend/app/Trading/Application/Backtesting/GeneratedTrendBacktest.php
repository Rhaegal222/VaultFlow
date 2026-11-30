<?php

declare(strict_types=1);

namespace App\Trading\Application\Backtesting;

use App\Trading\Domain\Strategies\MovingAverageTrendStrategy;
use DateTimeImmutable;

/** V1 compatibility entry point, preserving the original digest and result contract. */
final class GeneratedTrendBacktest
{
    public const RECEIPT_VERSION = 1;

    public function run(array $evidence, array $schedule, DateTimeImmutable $recordedCutoff,
        int $fastWindow, int $slowWindow, int $startingCashCents, int $commissionCents, array $policy): array
    {
        $result = (new GeneratedStrategyBacktest())->run($evidence, $schedule, $recordedCutoff,
            MovingAverageTrendStrategy::ALGORITHM_VERSION, ['fast' => $fastWindow, 'slow' => $slowWindow],
            $startingCashCents, $commissionCents, $policy);
        $result['run_input_digest'] = hash('sha256', json_encode([
            'schema' => self::RECEIPT_VERSION, 'algorithm' => $result['algorithm_version'],
            'snapshot' => $result['snapshot_digest'], 'fast' => $fastWindow, 'slow' => $slowWindow,
            'starting_cash_cents' => $startingCashCents, 'commission_cents' => $commissionCents,
            'policy' => ['enabled' => ($policy['enabled'] ?? false) === true,
                'minimum_reserve_cents' => $policy['minimum_reserve_cents'],
                'max_total_exposure_bps' => $policy['max_total_exposure_bps']],
        ], JSON_THROW_ON_ERROR));
        unset($result['receipt_version'], $result['engine_version'], $result['strategy_parameters']);

        return $result;
    }
}
