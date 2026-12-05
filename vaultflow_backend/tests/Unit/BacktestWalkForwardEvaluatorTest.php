<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Trading\Application\Backtesting\BacktestHoldoutEvaluator;
use App\Trading\Application\Backtesting\BacktestWalkForwardEvaluator;
use App\Trading\Domain\Strategies\MovingAverageTrendStrategy;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class BacktestWalkForwardEvaluatorTest extends TestCase
{
    private function fixture(): array
    {
        $rows = $schedule = [];
        foreach ([100, 100, 120, 100, 100, 100, 120, 150, 100, 100, 120, 50] as $i => $close) {
            $day = sprintf('2020-03-%02d', $i + 2);
            $rows[] = ['instrument' => 'synthetic-instrument', 'source' => 'synthetic-source', 'revision' => 'v1',
                'date' => $day, 'open_cents' => 100, 'close_cents' => $close,
                'open_at' => new DateTimeImmutable($day.'T09:00:00Z'), 'close_at' => new DateTimeImmutable($day.'T16:00:00Z'),
                'known_at' => new DateTimeImmutable($day.'T16:01:00Z'), 'recorded_at' => new DateTimeImmutable($day.'T16:02:00Z')];
        }
        for ($i = 0; $i < count($rows) - 1; $i++) {
            $schedule[$i] = ['cutoff' => $rows[$i]['recorded_at'], 'valid_until' => $rows[$i + 1]['open_at']];
        }
        $folds = [];
        foreach ([0, 4] as $start) {
            $freeze = $rows[$start + 3]['recorded_at']->modify('+1 minute');
            $receipt = (new BacktestHoldoutEvaluator())->calibrate(array_slice($rows, $start, 4),
                array_slice($schedule, $start, 3), $freeze, MovingAverageTrendStrategy::ALGORITHM_VERSION,
                ['fast' => 2, 'slow' => 3], 1000, 0, $this->policy());
            $folds[] = ['freeze_at' => $freeze, 'recorded_cutoff' => $rows[$start + 7]['recorded_at']->modify('+1 minute'),
                'calibration_digest' => $receipt['calibration_digest']];
        }

        return [$rows, $schedule, $folds];
    }

    private function policy(): array
    {
        return ['enabled' => true, 'minimum_reserve_cents' => 0, 'max_total_exposure_bps' => 10000];
    }

    private function runWalk(array $rows, array $schedule, array $folds, int $training = 4, int $holdout = 4): array
    {
        return (new BacktestWalkForwardEvaluator())->run($rows, $schedule, $training, $holdout, $folds,
            MovingAverageTrendStrategy::ALGORITHM_VERSION, ['fast' => 2, 'slow' => 3], 1000, 0, $this->policy());
    }

    public function test_rolling_nonoverlapping_holdouts_keep_independent_capital_and_exact_summary(): void
    {
        [$rows, $schedule, $folds] = $this->fixture();
        $result = $this->runWalk($rows, $schedule, $folds);
        self::assertSame(['positive_folds' => 1, 'negative_folds' => 1, 'flat_folds' => 0,
            'worst_fold_pnl_cents' => -500, 'best_fold_pnl_cents' => 500], $result['summary']);
        self::assertSame([4, 8], array_column($result['folds'], 'holdout_start_index'));
        self::assertSame([0, 4], array_column($result['folds'], 'training_start_index'));
        self::assertSame(1500, $result['folds'][0]['result']['holdout']['metrics']['ending_equity_cents']);
        self::assertSame(1000, $result['folds'][1]['result']['holdout']['metrics']['starting_cash_cents']);
        self::assertSame(500, $result['folds'][1]['result']['holdout']['metrics']['ending_equity_cents']);
        self::assertFalse($result['qualified']);
        self::assertFalse($result['execution_authority']);
        self::assertArrayNotHasKey('aggregate_equity', $result);
        self::assertSame($result, $this->runWalk($rows, array_reverse($schedule, true), $folds));
    }

    public function test_later_holdout_mutation_preserves_earlier_fold_and_frozen_calibration(): void
    {
        [$rows, $schedule, $folds] = $this->fixture();
        $original = $this->runWalk($rows, $schedule, $folds);
        $rows[11]['close_cents'] = 100;
        $changed = $this->runWalk($rows, $schedule, $folds);
        self::assertSame($original['folds'][0], $changed['folds'][0]);
        self::assertSame($original['folds'][1]['result']['calibration'], $changed['folds'][1]['result']['calibration']);
        self::assertSame(1, $changed['summary']['flat_folds']);
        self::assertNotSame($original['walk_forward_digest'], $changed['walk_forward_digest']);
    }

    public function test_invalid_receipts_temporal_order_window_and_schedule_fail_closed(): void
    {
        [$rows, $schedule, $folds] = $this->fixture();
        $badDigest = $folds; $badDigest[1]['calibration_digest'] = str_repeat('0', 64);
        $overlap = $folds; $overlap[0]['recorded_cutoff'] = $folds[1]['freeze_at']->modify('+1 second');
        $badSchedule = $schedule; unset($badSchedule[3]);
        foreach ([
            [$rows, $schedule, $badDigest, 4, 4], [$rows, $schedule, $overlap, 4, 4],
            [$rows, $badSchedule, $folds, 4, 4], [$rows, $schedule, array_reverse($folds), 4, 4],
            [$rows, $schedule, $folds, 3, 4], [$rows, $schedule, $folds, 4, 5],
            [$rows, $schedule, array_fill(0, 17, $folds[0]), 4, 4],
        ] as [$evidence, $slots, $plan, $training, $holdout]) {
            try {
                $this->runWalk($evidence, $slots, $plan, $training, $holdout);
                self::fail('Invalid walk-forward accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
        $boundary = $schedule; $boundary[3]['cutoff'] = $boundary[3]['cutoff']->modify('+1 second');
        self::assertNotSame($this->runWalk($rows, $schedule, $folds)['walk_forward_digest'],
            $this->runWalk($rows, $boundary, $folds)['walk_forward_digest']);
    }
}
