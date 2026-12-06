<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Reconciliation\MinorAmount;
use App\Services\FinancialPlanning\MarketData\DeclaredValuationComponent;
use App\Services\FinancialPlanning\MarketData\IndicativeAssetPerformanceService;
use App\Services\FinancialPlanning\MarketData\IndicativePortfolioAggregationService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class IndicativeAssetPerformanceTest extends TestCase
{
    private function money(int $value, string $currency = 'EUR', int $scale = 2): MinorAmount
    {
        return new MinorAmount($value, $currency, $scale);
    }

    public function test_gain_loss_and_zero_basis_are_distinct_from_unknown(): void
    {
        $service = new IndicativeAssetPerformanceService();
        $profit = $service->performance($this->money(9), $this->money(8), 'EUR', 2, 0);
        self::assertSame('1', $profit['unrealized_gain_minor']);
        self::assertSame('12', $profit['return_percent']); // 12.5% rounds to even 12.
        self::assertSame('-12', $service->performance($this->money(7), $this->money(8), 'EUR', 2, 0)['return_percent']);
        self::assertSame('38', $service->performance($this->money(11), $this->money(8), 'EUR', 2, 0)['return_percent']);
        $zero = $service->performance($this->money(0), $this->money(0), 'EUR', 2, 2);
        self::assertSame('0', $zero['unrealized_gain_minor']);
        self::assertNull($zero['return_percent']);
        self::assertSame('zero_basis', $zero['return_reason']);
        $missing = $service->performance($this->money(9), null, 'EUR', 2, 2);
        self::assertNull($missing['unrealized_gain_minor']);
        self::assertSame('unknown', $missing['status']);
        self::assertFalse($profit['qualified']);
        self::assertFalse($profit['posting_authority']);
        self::assertSame('unknown', $profit['tax_status']);
    }

    public function test_simple_interest_preserves_sign_and_rounds_month_independently(): void
    {
        $service = new IndicativeAssetPerformanceService();
        $result = $service->simpleInterest($this->money(15), '0.4', 'EUR', 2);
        self::assertSame('6', $result['annual_interest_minor']);
        self::assertSame('0', $result['monthly_interest_minor']); // exact 0.5 -> 0
        $result = $service->simpleInterest($this->money(-39), '0.4', 'EUR', 2);
        self::assertSame('-16', $result['annual_interest_minor']);
        self::assertSame('-1', $result['monthly_interest_minor']);
        $result = $service->simpleInterest($this->money(31), '0.2', 'EUR', 2);
        self::assertSame('6', $result['annual_interest_minor']);
        self::assertSame('1', $result['monthly_interest_minor']); // 6.2/12, not rounded annual 6/12
        self::assertSame('0', $service->simpleInterest($this->money(0), '0', 'EUR', 2)['annual_interest_minor']);
        self::assertNull($service->simpleInterest($this->money(0), null, 'EUR', 2)['annual_interest_minor']);
        self::assertFalse($result['realized']);
        self::assertFalse($result['compounded']);
    }

    public function test_coverage_unknown_and_signed_liability_without_mixed_currency(): void
    {
        $service = new IndicativePortfolioAggregationService();
        $cash = new DeclaredValuationComponent('cash-a','cash',$this->money(42),'synthetic-r1');
        $custody = new DeclaredValuationComponent('custody-a','custody',null);
        $debt = new DeclaredValuationComponent('debt-a','liability',$this->money(-17));
        $result = $service->portfolio([$cash,$custody,$debt],'EUR',2);
        self::assertSame('25',$result['observed_subtotal_minor']);
        self::assertNull($result['estimate_total_minor']);
        self::assertSame(['custody-a'],$result['missing_ids']);
        self::assertSame(2,$result['known_count']);
        self::assertNull($result['categories']['custody']['observed_minor']);
        self::assertNull($result['categories']['receivable']['complete_minor']);
        $zero = new DeclaredValuationComponent('custody-a','custody',$this->money(0));
        $complete = $service->portfolio([$debt,$zero,$cash],'EUR',2);
        self::assertSame('25',$complete['estimate_total_minor']);
        self::assertTrue($complete['declared_scope_complete']);
        self::assertFalse($complete['scope_is_owner_wide']);
        self::assertSame('0',$complete['categories']['custody']['complete_minor']);
        self::assertNull($service->portfolio([],'EUR',2)['estimate_total_minor']);
        self::assertSame($complete,$service->portfolio([$cash,$debt,$zero],'EUR',2));
        self::assertFalse($complete['qualified']);
    }

    public function test_declared_basis_sum_uses_exact_strings_and_incomplete_components_block_total(): void
    {
        $service = new IndicativePortfolioAggregationService();
        $a = new DeclaredValuationComponent('lot-a','cost_basis',$this->money(PHP_INT_MAX));
        $b = new DeclaredValuationComponent('lot-b','cost_basis',$this->money(2));
        self::assertSame(bcadd((string)PHP_INT_MAX,'2',0),$service->costBasis([$a,$b],'EUR',2)['estimate_total_minor']);
        $unknown = new DeclaredValuationComponent('lot-b','cost_basis',null);
        self::assertNull($service->costBasis([$a,$unknown],'EUR',2)['estimate_total_minor']);
        self::assertSame((string)PHP_INT_MAX,$service->costBasis([$a,$unknown],'EUR',2)['observed_subtotal_minor']);
    }

    public function test_duplicate_currency_scale_and_sign_mismatches_fail_closed(): void
    {
        $aggregation = new IndicativePortfolioAggregationService();
        $performance = new IndicativeAssetPerformanceService();
        $cash = new DeclaredValuationComponent('cash-a','cash',$this->money(4));
        foreach ([
            fn () => $aggregation->portfolio([$cash,$cash],'EUR',2),
            fn () => $aggregation->portfolio([new DeclaredValuationComponent('cash-b','cash',$this->money(4,'USD'))],'EUR',2),
            fn () => $aggregation->portfolio([new DeclaredValuationComponent('cash-b','cash',$this->money(4,scale:3))],'EUR',2),
            fn () => new DeclaredValuationComponent('debt-a','liability',$this->money(4)),
            fn () => $performance->performance($this->money(4),$this->money(4,'USD'),'EUR',2,2),
            fn () => $performance->simpleInterest($this->money(4),'-0.1','EUR',2),
        ] as $invalid) {
            try {
                $invalid();
                self::fail('Incompatible declared input accepted.');
            } catch (InvalidArgumentException) {
                self::assertTrue(true);
            }
        }
    }
}
