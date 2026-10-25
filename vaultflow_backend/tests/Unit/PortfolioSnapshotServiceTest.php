<?php

namespace Tests\Unit;

use App\Services\FinancialPlanning\PortfolioSnapshotService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PortfolioSnapshotServiceTest extends TestCase
{
    public function test_separates_liquidity_investments_and_pac_without_double_counting(): void
    {
        // Synthetic example only; not based on user balances.
        $result = (new PortfolioSnapshotService())->summarize([
            ['type'=>'physical_cash','value_cents'=>400000,'currency'=>'EUR'],
            ['type'=>'remunerated_cash','value_cents'=>600000,'currency'=>'EUR','annual_gross_rate_bps'=>250],
            ['type'=>'investment','value_cents'=>200000,'currency'=>'EUR'],
        ], [['amount_cents'=>3500,'currency'=>'EUR','frequency'=>'monthly']], 500000);
        self::assertSame(1000000, $result['liquidity_cents']);
        self::assertSame(1200000, $result['portfolio_total_cents']);
        self::assertSame(500000, $result['reserve_excess_cents']);
        self::assertSame(15000, $result['annual_gross_remuneration_estimate_cents']);
        self::assertSame(42000, $result['annual_investment_contributions_cents']);
        self::assertTrue($result['monthly_contributions_included_in_savings_unknown']);
    }

    public function test_investment_does_not_count_toward_liquidity_floor(): void
    {
        $r=(new PortfolioSnapshotService())->summarize([
            ['type'=>'physical_cash','value_cents'=>100000,'currency'=>'EUR'],
            ['type'=>'investment','value_cents'=>900000,'currency'=>'EUR'],
        ],[],200000);
        self::assertFalse($r['minimum_reserve_satisfied']);
        self::assertSame(-100000,$r['reserve_excess_cents']);
    }

    public function test_rejects_mixed_currency_without_fx_quote(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new PortfolioSnapshotService())->summarize([
            ['type'=>'investment','value_cents'=>10000,'currency'=>'USD']
        ]);
    }
}
