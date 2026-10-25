<?php

namespace Tests\Unit;

use App\Services\FinancialPlanning\Arbitrage\BondCashFlowBuilder;
use App\Services\FinancialPlanning\Arbitrage\CostAndTaxEngine;
use App\Services\FinancialPlanning\Arbitrage\DiscountedCashFlow;
use App\Services\FinancialPlanning\Arbitrage\StressTestEngine;
use App\Services\FinancialPlanning\MarketData\MortgageOfferNormalizer;
use App\Services\FinancialPlanning\MarketData\OpportunityMonitor;
use PHPUnit\Framework\TestCase;
use InvalidArgumentException;

final class FinancialArbitrageEnginesTest extends TestCase
{
    public function test_xirr_on_one_year_cashflows(): void
    {
        $dcf = new DiscountedCashFlow();
        $flows = [['date'=>'2025-01-01','cents'=>-100000], ['date'=>'2026-01-01','cents'=>110000]];
        self::assertEqualsWithDelta(0.1, $dcf->xirr('2025-01-01', $flows), 0.001);
        self::assertEqualsWithDelta(0.0, $dcf->npv('2025-01-01', $flows, 0.1), 0.01);
    }

    public function test_xirr_rejects_no_sign_change(): void
    {
        self::assertNull((new DiscountedCashFlow())->xirr('2026-01-01', [
            ['date'=>'2026-01-01','cents'=>100],
            ['date'=>'2026-02-01','cents'=>100],
        ]));
    }

    public function test_coupon_and_bollo_are_explicit(): void
    {
        $tax = new CostAndTaxEngine();
        self::assertSame(8750, $tax->afterTaxCoupon(10000));
        self::assertSame(2000, $tax->annualCustodyCost(1000000));
    }

    public function test_bond_cashflow_builder_requires_dated_coupons(): void
    {
        $result = (new BondCashFlowBuilder())->build(
            '2026-01-01', 1000000, 950000,
            [['date'=>'2026-07-01','gross_cents'=>25000]],
            '2027-01-01', 1000000
        );
        self::assertSame(-950000, $result['flows'][0]['cents']);
        self::assertSame(21875, $result['flows'][1]['cents']);
        self::assertFalse($result['tax_basis_verified']);
    }

    public function test_stress_shock_detects_future_breach(): void
    {
        $result = (new StressTestEngine())->evaluate(
            [1=>10000, 2=>10000], 105000, 100000,
            ['emergency'=>['additional_outflows_cents'=>[2=>30000]]]
        );
        self::assertSame(2, $result['emergency']['first_breach_period']);
    }

    public function test_unconfirmed_mortgage_offer_needs_review(): void
    {
        $normalized = (new MortgageOfferNormalizer())->normalize([
            'provider_id'=>'bank-a','product_id'=>'fixed-1','observed_on'=>'2026-10-24',
            'source_url'=>'https://example.com/offer','currency'=>'EUR',
            'purpose'=>'purchase','rate_type'=>'fixed','status'=>'indicative',
            'principal_cents'=>4000000,'upfront_fees_cents'=>50000,
            'monthly_payment_cents'=>18000,'duration_months'=>360,
            'tan_bps'=>350,'taeg_bps'=>381,
        ]);
        $result = (new OpportunityMonitor())->screen([$normalized], '2026-10-25');
        self::assertSame('requires_review', $result[0]['status']);
        self::assertContains('not_binding', $result[0]['reasons']);
    }

    public function test_http_sources_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MortgageOfferNormalizer())->normalize([
            'provider_id'=>'x', 'product_id'=>'y', 'observed_on'=>'2026-10-24',
            'currency'=>'EUR','source_url'=>'http://example.com',
            'purpose'=>'purchase','rate_type'=>'fixed','status'=>'indicative',
            'principal_cents'=>100,'upfront_fees_cents'=>0,'monthly_payment_cents'=>1,
            'duration_months'=>1,'tan_bps'=>100,'taeg_bps'=>200,
        ]);
    }
}
