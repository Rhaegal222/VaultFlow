<?php

namespace Tests\Unit;

use App\Trading\Domain\Risk\RiskGate;
use App\Trading\Domain\Strategies\MovingAverageTrendStrategy;
use App\Trading\Application\Backtesting\DailyBarBacktester;
use PHPUnit\Framework\TestCase;

final class TradingFoundationTest extends TestCase
{
    public function test_live_orders_are_rejected_even_under_limits(): void
    {
        $result = (new RiskGate())->assess(
            ['equity_cents'=>100000,'liquid_reserve_cents'=>100000,'current_exposure_cents'=>0],
            ['notional_cents'=>1000,'cash_required_cents'=>1000,'mode'=>'LIVE',
             'instrument_verified'=>true,'market_data_fresh'=>true],
            ['enabled'=>true,'minimum_reserve_cents'=>10000,'max_total_exposure_bps'=>9000]
        );
        self::assertFalse($result['allowed']);
        self::assertContains('live_execution_disabled', $result['reasons']);
    }

    public function test_reserve_floor_rejects_order(): void
    {
        $result = (new RiskGate())->assess(
            ['equity_cents'=>100000,'liquid_reserve_cents'=>12000,'current_exposure_cents'=>0],
            ['notional_cents'=>5000,'cash_required_cents'=>5000,'mode'=>'PAPER',
             'instrument_verified'=>true,'market_data_fresh'=>true],
            ['enabled'=>true,'minimum_reserve_cents'=>10000,'max_total_exposure_bps'=>9000]
        );
        self::assertContains('liquidity_floor_violation', $result['reasons']);
    }

    public function test_trend_signal_uses_only_closes_so_far(): void
    {
        $signals = (new MovingAverageTrendStrategy())->generate([100,100,100,110,120], 2, 3);
        self::assertSame('ENTER_LONG', $signals[3]);
        self::assertSame('HOLD', $signals[4]);
    }

    public function test_backtest_fills_at_next_bar_open(): void
    {
        $bars = [
            ['date'=>'2026-01-01','open_cents'=>1000,'close_cents'=>1000],
            ['date'=>'2026-01-02','open_cents'=>1100,'close_cents'=>1500],
            ['date'=>'2026-01-03','open_cents'=>1200,'close_cents'=>1400],
        ];
        $result = (new DailyBarBacktester())->run(
            $bars,[0=>'ENTER_LONG',1=>'EXIT_LONG'],100000,0,
            ['enabled'=>true,'minimum_reserve_cents'=>0,'max_total_exposure_bps'=>10000]
        );
        self::assertSame('2026-01-02', $result['fills'][0]['date']);
        self::assertSame(1100, $result['fills'][0]['price_cents']);
        self::assertSame('2026-01-03', $result['fills'][1]['date']);
    }
}
