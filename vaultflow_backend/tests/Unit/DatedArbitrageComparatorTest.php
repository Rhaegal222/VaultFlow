<?php

namespace Tests\Unit;

use App\Services\FinancialPlanning\Arbitrage\DatedArbitrageComparator;
use App\Services\FinancialPlanning\Arbitrage\LoanCashFlowBuilder;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DatedArbitrageComparatorTest extends TestCase
{
    public function test_two_alternatives_are_compared_on_identical_dates(): void
    {
        $r = (new DatedArbitrageComparator())->compare(
            '2026-01-01', 2000000, 1000000,
            [['date'=>'2026-01-01','cents'=>-400000], ['date'=>'2027-01-01','cents'=>100000]],
            [['date'=>'2026-01-01','cents'=>-100000], ['date'=>'2027-01-01','cents'=>-100000]],
            0
        );
        self::assertSame(100000, $r['incremental_npv_cents']);
        self::assertTrue($r['financed_satisfies_reserve']);
        self::assertSame(100000, $r['ending_liquidity_difference_cents']);
    }

    public function test_loan_cashflows_include_disbursement_and_all_fees(): void
    {
        $result = (new LoanCashFlowBuilder())->build(
            '2026-01-01', 100000, 2000,
            [['date'=>'2026-01-01','cents'=>100000]],
            [['date'=>'2027-01-01','cents'=>110000]],
            [['date'=>'2026-01-01','cents'=>1000]]
        );
        self::assertSame(100000, $result['total_disbursed_cents']);
        self::assertCount(4, $result['borrower_flows']);
        self::assertGreaterThan(0.1, $result['indicative_effective_annual_cost']);
    }

    public function test_mismatch_between_principal_and_staged_disbursement_fails(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new LoanCashFlowBuilder())->build(
            '2026-01-01', 100000, 0,
            [['date'=>'2026-01-01','cents'=>90000]],
            [['date'=>'2027-01-01','cents'=>110000]]
        );
    }
}
