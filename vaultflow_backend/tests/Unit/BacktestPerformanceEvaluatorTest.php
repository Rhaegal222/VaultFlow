<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Trading\Application\Backtesting\BacktestPerformanceEvaluator;
use App\Trading\Domain\Strategies\DiagnosticStrategyRegistry;
use App\Trading\Domain\Strategies\MovingAverageTrendStrategy;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class BacktestPerformanceEvaluatorTest extends TestCase
{
    private function fixture(array $closes): array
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

    private function runTrend(array $closes, int $cash = 1000, int $fee = 10): array
    {
        [$rows, $schedule, $cutoff] = $this->fixture($closes);
        return (new BacktestPerformanceEvaluator())->run($rows, array_slice($schedule, 2, null, true), $cutoff,
            MovingAverageTrendStrategy::ALGORITHM_VERSION, ['fast' => 2, 'slow' => 3], $cash, $fee,
            ['enabled' => true, 'minimum_reserve_cents' => 0, 'max_total_exposure_bps' => 10000]);
    }

    public function test_closed_trade_commissions_realized_loss_drawdown_and_benchmark(): void
    {
        $result = $this->runTrend([100, 100, 120, 80, 90]);
        $m = $result['metrics'];
        self::assertSame(980, $m['ending_equity_cents']);
        self::assertSame(-20, $m['net_pnl_cents']);
        self::assertSame(-20, $m['realized_net_pnl_cents']);
        self::assertSame(0, $m['unrealized_net_pnl_cents']);
        self::assertSame(20, $m['paid_commissions_cents']);
        self::assertSame(['numerator' => '-20', 'denominator' => '1000'], $m['net_return']);
        self::assertSame(['numerator' => '190', 'denominator' => '1000'], $m['maximum_close_drawdown']);
        self::assertSame(['numerator' => '720', 'denominator' => '810'], $m['maximum_close_exposure']);
        self::assertSame(1, $m['invested_closes']);
        self::assertSame(2, $m['fill_count']);
        self::assertSame(1000, $m['benchmark']['ending_equity_cents']);
        self::assertSame(-20, $m['benchmark']['excess_pnl_cents']);
        self::assertFalse($m['qualified']);
        self::assertFalse($m['execution_authority']);
        self::assertSame($result, $this->runTrend([100, 100, 120, 80, 90]));
    }

    public function test_open_trade_entry_fee_in_basis_without_hypothetical_exit_fee(): void
    {
        $m = $this->runTrend([100, 100, 120, 140, 150])['metrics'];
        self::assertSame(1440, $m['ending_equity_cents']);
        self::assertSame(910, $m['open_cost_basis_cents']);
        self::assertSame(1350, $m['ending_market_value_cents']);
        self::assertSame(10, $m['paid_commissions_cents']);
        self::assertSame(0, $m['realized_net_pnl_cents']);
        self::assertSame(440, $m['unrealized_net_pnl_cents']);
        self::assertSame(440, $m['net_pnl_cents']);
        self::assertSame(2, $m['invested_closes']);
        self::assertSame(['numerator' => '1350', 'denominator' => '1440'], $m['maximum_close_exposure']);
    }

    public function test_zero_capital_is_undefined_not_zero_percent_and_large_cash_is_exact(): void
    {
        [$rows, $schedule, $cutoff] = $this->fixture([100, 100, 120, 80, 90]);
        $engine = new BacktestPerformanceEvaluator();
        $run = fn ($cash) => $engine->run($rows, $schedule, $cutoff, DiagnosticStrategyRegistry::CASH_BASELINE,
            [], $cash, 10, ['enabled' => true, 'minimum_reserve_cents' => 0, 'max_total_exposure_bps' => 10000]);
        $zero = $run(0)['metrics'];
        self::assertSame(0, $zero['net_pnl_cents']);
        self::assertNull($zero['net_return']);
        self::assertNull($zero['maximum_close_drawdown']);
        self::assertNull($zero['maximum_close_exposure']);
        self::assertNull($zero['benchmark']['excess_return']);
        $large = $run(PHP_INT_MAX)['metrics'];
        self::assertSame(PHP_INT_MAX, $large['ending_equity_cents']);
        self::assertSame(['numerator' => '0', 'denominator' => (string) PHP_INT_MAX], $large['net_return']);
        self::assertSame($large['net_return'], $large['maximum_close_drawdown']);
        self::assertSame(0, $large['paid_commissions_cents']);
    }

    public function test_digest_binds_changed_inputs_and_drawdown_uses_relative_peak(): void
    {
        $first = $this->runTrend([100, 100, 120, 140, 130]);
        $second = $this->runTrend([100, 100, 120, 140, 125]);
        // Both exit on the next bar only if the previous signal changes; final mark is otherwise used.
        self::assertNotSame($first['evaluation_digest'], $second['evaluation_digest']);
        self::assertSame(['numerator' => '90', 'denominator' => '1350'], $first['metrics']['maximum_close_drawdown']);
        self::assertSame(['peak_date' => '2020-03-05', 'trough_date' => '2020-03-06'], $first['metrics']['drawdown_dates']);
    }
}
