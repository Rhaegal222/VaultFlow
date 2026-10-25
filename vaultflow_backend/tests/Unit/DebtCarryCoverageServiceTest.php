<?php

namespace Tests\Unit;

use App\Services\FinancialPlanning\DebtCarryCoverageService;
use PHPUnit\Framework\TestCase;

final class DebtCarryCoverageServiceTest extends TestCase
{
    private function example(): array
    {
        return [
            'loan_principal_cents'=>2500000,
            'mortgage_tan_bps'=>400,
            'term_months'=>240,
            'available_portfolio_cents'=>5000000,
            'monthly_distributed_income_cents'=>7000,
            'minimum_liquidity_cents'=>500000,
            'liquidity_after_transaction_cents'=>1000000,
            'financing_eligibility_confirmed'=>true,
            'investment_income_verified'=>true,
            'income_reliable_for_debt_service'=>false,
        ];
    }

    public function test_distinguishes_interest_coverage_from_payment_coverage(): void
    {
        $r=(new DebtCarryCoverageService())->evaluate($this->example());
        self::assertGreaterThan($r['payment_coverage_bps'], $r['initial_interest_coverage_bps']);
        self::assertGreaterThan(0, $r['monthly_payment_gap_cents']);
        self::assertContains('income_cannot_be_assumed_for_debt_service', $r['flags']);
    }

    public function test_liquidity_floor_is_enforced(): void
    {
        $r=(new DebtCarryCoverageService())->evaluate([
            ...$this->example(), 'liquidity_after_transaction_cents'=>100000
        ]);
        self::assertContains('reserve_breach', $r['flags']);
    }

    public function test_zero_interest_does_not_fake_a_coverage_ratio(): void
    {
        $r=(new DebtCarryCoverageService())->evaluate([
            ...$this->example(), 'mortgage_tan_bps'=>0
        ]);
        self::assertNull($r['initial_interest_coverage_bps']);
    }
}
