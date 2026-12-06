<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Trading\Application\Backtesting\DailyBarBacktester;
use App\Trading\Domain\Risk\RiskGate;
use App\Trading\Domain\Strategies\MovingAverageTrendStrategy;
use App\Trading\Domain\TradingIntegerMath;
use DomainException;
use InvalidArgumentException;
use OverflowException;
use PHPUnit\Framework\TestCase;

final class TradingArithmeticBoundaryTest extends TestCase
{
    private function policy(int $reserve = 0, int $bps = 10000): array
    {
        return ['enabled' => true, 'minimum_reserve_cents' => $reserve, 'max_total_exposure_bps' => $bps];
    }

    private function bars(int $secondClose = 1, int $thirdOpen = 1): array
    {
        return [
            ['date' => '2020-03-02', 'open_cents' => 1, 'close_cents' => 1],
            ['date' => '2020-03-03', 'open_cents' => 1, 'close_cents' => $secondClose],
            ['date' => '2020-03-04', 'open_cents' => $thirdOpen, 'close_cents' => 1],
        ];
    }

    public function test_risk_exposure_exact_at_integer_limits_and_one_cent_over(): void
    {
        $gate = new RiskGate();
        $account = ['equity_cents' => PHP_INT_MAX, 'liquid_reserve_cents' => PHP_INT_MAX, 'current_exposure_cents' => 0];
        $order = ['mode' => 'PAPER', 'notional_cents' => PHP_INT_MAX, 'cash_required_cents' => 0,
            'instrument_verified' => true, 'market_data_fresh' => true];
        self::assertTrue($gate->assess($account, $order, $this->policy())['allowed']);
        $account['current_exposure_cents'] = 1;
        self::assertContains('exposure_limit_violation', $gate->assess($account, $order, $this->policy())['reasons']);
        $account['current_exposure_cents'] = 0;
        $order['notional_cents'] = intdiv(PHP_INT_MAX, 2);
        self::assertTrue($gate->assess($account, $order, $this->policy(bps: 5000))['allowed']);
        $order['notional_cents']++;
        self::assertFalse($gate->assess($account, $order, $this->policy(bps: 5000))['allowed']);
    }

    public function test_checked_math_and_backtest_keep_exact_maximum_and_abort_on_overflow(): void
    {
        self::assertSame(PHP_INT_MAX, TradingIntegerMath::add(PHP_INT_MAX - 1, 1));
        self::assertSame(PHP_INT_MAX, TradingIntegerMath::multiply(PHP_INT_MAX, 1));
        self::assertSame(0, TradingIntegerMath::multiply(PHP_INT_MAX, 0));
        $engine = new DailyBarBacktester();
        $result = $engine->run($this->bars(), [0 => 'ENTER_LONG', 1 => 'EXIT_LONG'], PHP_INT_MAX, 0, $this->policy());
        self::assertSame(PHP_INT_MAX, $result['ending_cash_cents']);
        self::assertSame(PHP_INT_MAX, $result['ending_equity_cents']);
        self::assertFalse($result['qualified']);
        foreach ([
            fn () => TradingIntegerMath::add(PHP_INT_MAX, 1),
            fn () => TradingIntegerMath::multiply(PHP_INT_MAX, 2),
            fn () => $engine->run($this->bars(2), [0 => 'ENTER_LONG'], PHP_INT_MAX, 0, $this->policy()),
            fn () => $engine->run($this->bars(1, 2), [0 => 'ENTER_LONG', 1 => 'EXIT_LONG'], PHP_INT_MAX, 0, $this->policy()),
        ] as $call) {
            try {
                $call();
                self::fail('Unrepresentable amount accepted.');
            } catch (OverflowException $exception) {
                self::assertSame('Trading amount exceeds integer range.', $exception->getMessage());
            }
        }
    }

    public function test_budget_does_not_underflow_and_invalid_policy_is_rejected_without_fills(): void
    {
        $engine = new DailyBarBacktester();
        $result = $engine->run($this->bars(), [0 => 'ENTER_LONG'], 0, PHP_INT_MAX, $this->policy(PHP_INT_MAX));
        self::assertSame([], $result['fills']);
        self::assertSame(0, $result['ending_cash_cents']);
        $this->expectException(InvalidArgumentException::class);
        $engine->run($this->bars(), [], 0, 0, $this->policy(bps: 10001));
    }

    public function test_sale_cannot_create_negative_cash_in_no_leverage_diagnostic(): void
    {
        $bars = $this->bars();
        $bars[1]['open_cents'] = 100;
        $this->expectException(DomainException::class);
        (new DailyBarBacktester())->run($bars, [0 => 'ENTER_LONG', 1 => 'EXIT_LONG'], 150, 50, $this->policy());
    }

    public function test_moving_average_retains_one_cent_distinctions_at_integer_limits(): void
    {
        $strategy = new MovingAverageTrendStrategy();
        self::assertSame([2 => 'ENTER_LONG', 3 => 'EXIT_LONG'],
            $strategy->generate([PHP_INT_MAX - 1, PHP_INT_MAX, PHP_INT_MAX, PHP_INT_MAX - 1], 2, 3));
        self::assertSame([1 => 'HOLD'], $strategy->generate([PHP_INT_MAX, PHP_INT_MAX], 1, 2));
        self::assertSame([2 => 'ENTER_LONG'], $strategy->generate([1, 2, 2], 2, 3));
    }
}
