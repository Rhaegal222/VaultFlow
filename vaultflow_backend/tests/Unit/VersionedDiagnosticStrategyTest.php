<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Trading\Application\Backtesting\GeneratedStrategyBacktest;
use App\Trading\Application\Backtesting\GeneratedTrendBacktest;
use App\Trading\Domain\Strategies\DiagnosticStrategyRegistry;
use App\Trading\Domain\Strategies\MovingAverageTrendStrategy;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class VersionedDiagnosticStrategyTest extends TestCase
{
    private function fixture(): array
    {
        $rows = $schedule = [];
        foreach ([100, 100, 120, 80, 90] as $i => $close) {
            $day = '2020-03-0'.($i + 2);
            $rows[] = ['instrument' => 'synthetic-instrument', 'source' => 'synthetic-source', 'revision' => 'v1',
                'date' => $day, 'open_cents' => 100, 'close_cents' => $close,
                'open_at' => new DateTimeImmutable($day.'T09:00:00Z'), 'close_at' => new DateTimeImmutable($day.'T16:00:00Z'),
                'known_at' => new DateTimeImmutable($day.'T16:01:00Z'), 'recorded_at' => new DateTimeImmutable('2020-03-08T00:00:00Z')];
        }
        for ($i = 0; $i < 4; $i++) {
            $schedule[$i] = ['cutoff' => $rows[$i]['known_at'], 'valid_until' => $rows[$i + 1]['open_at']];
        }

        return [$rows, $schedule, new DateTimeImmutable('2020-03-08T00:00:00Z')];
    }

    private function policy(): array
    {
        return ['enabled' => true, 'minimum_reserve_cents' => 0, 'max_total_exposure_bps' => 10000];
    }

    public function test_exact_versioned_registry_rejects_unknown_versions_and_untyped_or_extra_parameters(): void
    {
        $registry = new DiagnosticStrategyRegistry();
        $version = MovingAverageTrendStrategy::ALGORITHM_VERSION;
        foreach ([
            ['latest', []], ['moving-average-exact-v2', ['fast' => 2, 'slow' => 3]],
            [$version, ['fast' => '2', 'slow' => 3]], [$version, ['fast' => 2, 'slow' => 3, 'extra' => true]],
            [$version, ['fast' => 3, 'slow' => 3]], [DiagnosticStrategyRegistry::CASH_BASELINE, ['fast' => 1]],
        ] as [$id, $parameters]) {
            try {
                $registry->resolve($id, $parameters);
                self::fail('Unsupported strategy configuration accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
        self::assertSame(['fast' => 2, 'slow' => 3], $registry->resolve($version, ['slow' => 3, 'fast' => 2])->parameters());
    }

    public function test_v2_trend_replay_and_v1_receipt_contract(): void
    {
        [$rows, $schedule, $cutoff] = $this->fixture();
        $schedule = array_slice($schedule, 2, null, true);
        $engine = new GeneratedStrategyBacktest();
        $version = MovingAverageTrendStrategy::ALGORITHM_VERSION;
        $run = fn ($params) => $engine->run($rows, $schedule, $cutoff, $version, $params, 1000, 0, $this->policy());
        $v2 = $run(['fast' => 2, 'slow' => 3]);
        self::assertSame($v2, $run(['slow' => 3, 'fast' => 2]));
        self::assertSame(2, $v2['receipt_version']);
        self::assertSame('daily-bar-diagnostic-v1', $v2['engine_version']);
        self::assertSame(['fast' => 2, 'slow' => 3], $v2['strategy_parameters']);
        self::assertFalse($v2['qualified']);
        self::assertFalse($v2['execution_authority']);
        $v1 = (new GeneratedTrendBacktest())->run($rows, $schedule, $cutoff, 2, 3, 1000, 0, $this->policy());
        self::assertSame(hash('sha256', json_encode(['schema' => 1, 'algorithm' => $version,
            'snapshot' => $v1['snapshot_digest'], 'fast' => 2, 'slow' => 3,
            'starting_cash_cents' => 1000, 'commission_cents' => 0, 'policy' => $this->policy()], JSON_THROW_ON_ERROR)),
            $v1['run_input_digest']);
        self::assertNotSame($v1['run_input_digest'], $v2['run_input_digest']);
        $v2['run_input_digest'] = $v1['run_input_digest'];
        unset($v2['receipt_version'], $v2['engine_version'], $v2['strategy_parameters']);
        self::assertSame($v1, $v2);
    }

    public function test_inert_cash_baseline_uses_same_temporal_contract_and_never_grants_authority(): void
    {
        [$rows, $schedule, $cutoff] = $this->fixture();
        $engine = new GeneratedStrategyBacktest();
        $run = fn ($slots) => $engine->run($rows, $slots, $cutoff, DiagnosticStrategyRegistry::CASH_BASELINE,
            [], 1000, 0, $this->policy());
        $result = $run($schedule);
        self::assertSame(['HOLD', 'HOLD', 'HOLD', 'HOLD'], array_column($result['generated_signals'], 'signal'));
        self::assertSame([], $result['fills']);
        self::assertSame(1000, $result['ending_equity_cents']);
        self::assertFalse($result['risk_gate_authorized']);
        self::assertFalse($result['qualified']);
        self::assertFalse($result['execution_authority']);
        $schedule[0]['cutoff'] = $rows[1]['open_at'];
        $this->expectException(InvalidArgumentException::class);
        $run($schedule);
    }
}
