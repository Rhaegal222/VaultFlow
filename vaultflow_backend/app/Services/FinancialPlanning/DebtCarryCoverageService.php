<?php

namespace App\Services\FinancialPlanning;

use InvalidArgumentException;

/**
 * Fixed-rate financing vs distributed portfolio income. All amounts integer
 * cents, rate bps. Does not infer coupon cashflow from bond yield to maturity.
 */
final class DebtCarryCoverageService
{
    public function evaluate(array $input): array
    {
        foreach (['loan_principal_cents','mortgage_tan_bps','term_months',
            'available_portfolio_cents','monthly_distributed_income_cents',
            'minimum_liquidity_cents','liquidity_after_transaction_cents'] as $key) {
            if (!isset($input[$key]) || !is_int($input[$key]) || $input[$key] < 0) {
                throw new InvalidArgumentException("Invalid {$key}");
            }
        }
        $principal = $input['loan_principal_cents'];
        $term = $input['term_months'];
        $tan = $input['mortgage_tan_bps'];
        if ($principal === 0 || $term < 1 || $term > 600 || $tan > 10000) {
            throw new InvalidArgumentException('Unsupported loan');
        }
        $monthlyRate = $tan / 120000;
        $payment = $monthlyRate === 0.0 ? $principal / $term :
            $principal * $monthlyRate / (1 - pow(1 + $monthlyRate, -$term));
        $income = $input['monthly_distributed_income_cents'];
        $firstInterest = (int) round($principal * $monthlyRate);
        $paymentCents = (int) round($payment);
        $flags = [];
        if ($input['liquidity_after_transaction_cents'] < $input['minimum_liquidity_cents']) {
            $flags[] = 'reserve_breach';
        }
        if (($input['financing_eligibility_confirmed'] ?? false) !== true) {
            $flags[] = 'financing_eligibility_unconfirmed';
        }
        if (($input['investment_income_verified'] ?? false) !== true) {
            $flags[] = 'investment_income_unverified';
        }
        if (($input['income_reliable_for_debt_service'] ?? false) !== true) {
            $flags[] = 'income_cannot_be_assumed_for_debt_service';
        }
        return [
            'first_month_interest_cents' => $firstInterest,
            'estimated_regular_payment_cents' => $paymentCents,
            'monthly_distributed_portfolio_income_cents' => $income,
            'initial_interest_coverage_bps' => $firstInterest === 0 ? null : (int) round(10000 * $income / $firstInterest),
            'payment_coverage_bps' => $paymentCents === 0 ? null : (int) round(10000 * $income / $paymentCents),
            'monthly_payment_gap_cents' => max(0, $paymentCents - $income),
            'flags' => $flags,
            'warning' => 'Income is not guaranteed. Loan principal repayment and fees remain payable; yield to maturity is not spendable coupon income.',
        ];
    }
}
