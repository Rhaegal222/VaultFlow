<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Trading\Application\Backtesting\BacktestHoldoutEvaluator;
use App\Trading\Domain\Strategies\MovingAverageTrendStrategy;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class BacktestHoldoutEvaluatorTest extends TestCase
{
    private function fixture(int $offset, array $closes): array
    {
        $rows = $schedule = [];
        foreach ($closes as $i => $close) {
            $day = sprintf('2020-03-%02d', $offset + $i);
            $rows[] = ['instrument' => 'synthetic-instrument', 'source' => 'synthetic-source', 'revision' => 'v1',
                'date' => $day, 'open_cents' => 100, 'close_cents' => $close,
                'open_at' => new DateTimeImmutable($day.'T09:00:00Z'), 'close_at' => new DateTimeImmutable($day.'T16:00:00Z'),
                'known_at' => new DateTimeImmutable($day.'T16:01:00Z'), 'recorded_at' => new DateTimeImmutable($day.'T16:02:00Z')];
        }
        for ($i = 0; $i < count($rows) - 1; $i++) {
            $schedule[$i] = ['cutoff' => $rows[$i]['recorded_at'], 'valid_until' => $rows[$i + 1]['open_at']];
        }

        return [$rows, $schedule];
    }

    private function policy(): array
    {
        return ['enabled' => true, 'minimum_reserve_cents' => 0, 'max_total_exposure_bps' => 10000];
    }

    private function freeze(): DateTimeImmutable
    {
        return new DateTimeImmutable('2020-03-07T00:00:00Z');
    }

    private function calibration(array $rows, array $schedule, array $parameters = ['fast' => 2, 'slow' => 3]): array
    {
        return (new BacktestHoldoutEvaluator())->calibrate($rows, $schedule, $this->freeze(),
            MovingAverageTrendStrategy::ALGORITHM_VERSION, $parameters, 1000, 0, $this->policy());
    }

    private function evaluate(array $train, array $trainSchedule, string $digest, array $test, array $testSchedule,
        array $parameters = ['fast' => 2, 'slow' => 3], int $commission = 0): array
    {
        return (new BacktestHoldoutEvaluator())->evaluate($train, $trainSchedule, $this->freeze(),
            MovingAverageTrendStrategy::ALGORITHM_VERSION, $parameters, 1000, $commission, $this->policy(),
            $digest, $test, $testSchedule, new DateTimeImmutable('2020-03-20T00:00:00Z'));
    }

    public function test_holdout_mutation_never_changes_calibration_and_each_phase_starts_flat(): void
    {
        [$train, $trainSchedule] = $this->fixture(2, [100, 100, 120, 140, 150]);
        [$test, $testSchedule] = $this->fixture(8, [100, 100, 120, 80, 90]);
        $calibration = $this->calibration($train, $trainSchedule);
        self::assertSame(1500, $calibration['metrics']['ending_equity_cents']);
        self::assertSame(1500, $calibration['metrics']['ending_market_value_cents']);
        $result = $this->evaluate($train, $trainSchedule, $calibration['calibration_digest'], $test, $testSchedule);
        self::assertSame($calibration, $result['calibration']);
        self::assertSame(1000, $result['holdout']['metrics']['starting_cash_cents']);
        self::assertSame(1000, $result['holdout']['metrics']['ending_equity_cents']);
        self::assertSame(2, $result['holdout']['metrics']['fill_count']);
        self::assertSame('2020-03-08', $result['holdout']['period']['first_date']);
        self::assertFalse($result['qualified']);
        self::assertFalse($result['execution_authority']);
        self::assertSame($result, $this->evaluate($train, array_reverse($trainSchedule, true),
            $calibration['calibration_digest'], $test, array_reverse($testSchedule, true), ['slow' => 3, 'fast' => 2]));
        $test[4]['open_cents'] = 50;
        $changed = $this->evaluate($train, $trainSchedule, $calibration['calibration_digest'], $test, $testSchedule);
        self::assertSame($calibration, $changed['calibration']);
        self::assertSame(500, $changed['holdout']['metrics']['ending_equity_cents']);
        self::assertNotSame($result['holdout_digest'], $changed['holdout_digest']);
    }

    public function test_changed_calibration_configuration_or_evidence_rejects_expected_digest(): void
    {
        [$train, $trainSchedule] = $this->fixture(2, [100, 100, 120, 140, 150]);
        [$test, $testSchedule] = $this->fixture(8, [100, 100, 120, 80, 90]);
        $digest = $this->calibration($train, $trainSchedule)['calibration_digest'];
        $changed = $train; $changed[0]['close_cents']++;
        $warmupChanged = $trainSchedule;
        $warmupChanged[0]['cutoff'] = $warmupChanged[0]['cutoff']->modify('+1 second');
        self::assertNotSame($digest, $this->calibration($train, $warmupChanged)['calibration_digest']);
        foreach ([
            [$changed, $digest, ['fast' => 2, 'slow' => 3], 0],
            [$train, $digest, ['fast' => 1, 'slow' => 3], 0],
            [$train, $digest, ['fast' => 2, 'slow' => 3], 1],
            [$train, str_repeat('0', 64), ['fast' => 2, 'slow' => 3], 0],
        ] as [$rows, $expected, $parameters, $fee]) {
            try {
                $this->evaluate($rows, $trainSchedule, $expected, $test, $testSchedule, $parameters, $fee);
                self::fail('Changed calibration accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('Calibration receipt does not match frozen configuration.', $exception->getMessage());
            }
        }
    }

    public function test_overlapping_pre_freeze_mixed_and_short_holdout_rejected(): void
    {
        [$train, $trainSchedule] = $this->fixture(2, [100, 100, 120, 140, 150]);
        [$test, $testSchedule] = $this->fixture(8, [100, 100, 120, 80, 90]);
        $digest = $this->calibration($train, $trainSchedule)['calibration_digest'];
        [$overlap, $overlapSchedule] = $this->fixture(6, [100, 100, 120, 80, 90]);
        $mixed = $test; foreach ($mixed as &$row) { $row['source'] = 'another-source'; } unset($row);
        $badSchedule = $testSchedule; unset($badSchedule[0]);
        $short = array_slice($test, 0, 3);
        $late = $test; $late[0]['recorded_at'] = $late[0]['recorded_at']->modify('+1 second');
        $preFreeze = $test;
        $preFreeze[0]['open_at'] = $this->freeze();
        foreach ([[$overlap, $overlapSchedule], [$mixed, $testSchedule], [$test, $badSchedule],
            [$short, array_slice($testSchedule, 0, 2, true)], [$late, $testSchedule], [$preFreeze, $testSchedule]] as [$rows, $schedule]) {
            try {
                $this->evaluate($train, $trainSchedule, $digest, $rows, $schedule);
                self::fail('Invalid holdout accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
        $train[4]['recorded_at'] = new DateTimeImmutable('2020-03-07T00:00:00.000001Z');
        $this->expectException(InvalidArgumentException::class);
        $this->calibration($train, $trainSchedule);
    }
}
