<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Trading\Application\Backtesting\BacktestSensitivityEvaluator;
use App\Trading\Domain\Strategies\MovingAverageTrendStrategy;
use DateTimeImmutable;
use InvalidArgumentException;
use OverflowException;
use PHPUnit\Framework\TestCase;

final class BacktestSensitivityEvaluatorTest extends TestCase
{
    private function fixture(array $closes = [100, 100, 120, 80, 90]): array
    {
        $rows = $schedule = [];
        foreach ($closes as $i => $close) {
            $day = '2020-03-0'.($i + 2);
            $rows[] = ['instrument' => 'synthetic-instrument', 'source' => 'synthetic-source', 'revision' => 'v1',
                'date' => $day, 'open_cents' => 100, 'close_cents' => $close,
                'open_at' => new DateTimeImmutable($day.'T09:00:00Z'), 'close_at' => new DateTimeImmutable($day.'T16:00:00Z'),
                'known_at' => new DateTimeImmutable($day.'T16:01:00Z'), 'recorded_at' => new DateTimeImmutable('2020-03-08T00:00:00Z')];
        }
        for ($i = 0; $i < count($rows) - 1; $i++) {
            $schedule[$i] = ['cutoff' => $rows[$i]['known_at'], 'valid_until' => $rows[$i + 1]['open_at']];
        }

        return [$rows, $schedule, new DateTimeImmutable('2020-03-08T00:00:00Z')];
    }

    private function scenario(string $id, int $fee = 0, int $factor = 10000, int $from = 4,
        array $parameters = ['fast' => 2, 'slow' => 3]): array
    {
        return ['id' => $id, 'parameters' => $parameters, 'commission_cents' => $fee,
            'shock_from_index' => $from, 'price_multiplier_bps' => $factor];
    }

    private function evaluate(array $rows, array $schedule, DateTimeImmutable $cutoff, array $scenarios): array
    {
        return (new BacktestSensitivityEvaluator())->run($rows, $schedule, $cutoff,
            MovingAverageTrendStrategy::ALGORITHM_VERSION, ['fast' => 2, 'slow' => 3], 1000, 0,
            ['enabled' => true, 'minimum_reserve_cents' => 0, 'max_total_exposure_bps' => 10000], $scenarios);
    }

    public function test_fee_price_and_parameter_scenarios_share_baseline_and_are_deterministic(): void
    {
        [$rows, $schedule, $cutoff] = $this->fixture();
        $before = $rows;
        $scenarios = [$this->scenario('shock', factor: 5000), $this->scenario('fees', fee: 10),
            $this->scenario('same'), $this->scenario('parameters', parameters: ['slow' => 3, 'fast' => 1])];
        $result = $this->evaluate($rows, $schedule, $cutoff, $scenarios);
        self::assertSame($before, $rows);
        self::assertSame($result, $this->evaluate($rows, array_reverse($schedule, true), $cutoff, array_reverse($scenarios)));
        self::assertSame(1000, $result['baseline']['metrics']['ending_equity_cents']);
        $byId = [];
        foreach ($result['scenarios'] as $entry) {
            $byId[$entry['definition']['id']] = $entry;
            self::assertFalse($entry['metrics']['qualified']);
        }
        self::assertSame(980, $byId['fees']['metrics']['ending_equity_cents']);
        self::assertSame(20, $byId['fees']['metrics']['paid_commissions_cents']);
        self::assertSame(500, $byId['shock']['metrics']['ending_equity_cents']);
        self::assertSame('synthetic_counterfactual', $byId['shock']['evidence_kind']);
        self::assertSame('original_declared', $byId['same']['evidence_kind']);
        self::assertSame($result['baseline']['evaluation_digest'], $byId['same']['evaluation_digest']);
        self::assertSame(['fast' => 1, 'slow' => 3], $byId['parameters']['definition']['parameters']);
        self::assertNotSame($result['baseline']['run_input_digest'], $byId['parameters']['run_input_digest']);
        self::assertFalse($result['qualified']);
        self::assertFalse($result['execution_authority']);
        self::assertNotSame($result['sensitivity_digest'], $this->evaluate($rows, $schedule, $cutoff,
            [$this->scenario('shock', factor: 6000)])['sensitivity_digest']);
    }

    public function test_missing_duplicate_untyped_or_excessive_scenarios_fail_closed(): void
    {
        [$rows, $schedule, $cutoff] = $this->fixture();
        $bad = $this->scenario('bad');
        $bad['price_multiplier_bps'] = '5000';
        foreach ([[], [$bad], [$this->scenario('a'), $this->scenario('a')], [$this->scenario('baseline')],
            [$this->scenario('a', factor: 0)], [$this->scenario('a', factor: 20001)],
            [$this->scenario('a', from: 5)], array_fill(0, 17, $this->scenario('a'))] as $scenarios) {
            try {
                $this->evaluate($rows, $schedule, $cutoff, $scenarios);
                self::fail('Invalid scenario accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
        unset($schedule[0]);
        $this->expectException(InvalidArgumentException::class);
        $this->evaluate($rows, $schedule, $cutoff, [$this->scenario('a')]);
    }

    public function test_nonrepresentable_or_zero_counterfactual_price_aborts_batch(): void
    {
        [$rows, $schedule, $cutoff] = $this->fixture();
        $rows[4]['close_cents'] = 1;
        try {
            $this->evaluate($rows, $schedule, $cutoff, [$this->scenario('same'), $this->scenario('zero', factor: 1)]);
            self::fail('Rounded zero price accepted.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Counterfactual price below one cent.', $exception->getMessage());
        }
        $rows[4]['close_cents'] = PHP_INT_MAX;
        $this->expectException(OverflowException::class);
        $this->evaluate($rows, $schedule, $cutoff, [$this->scenario('overflow', factor: 20000)]);
    }
}
