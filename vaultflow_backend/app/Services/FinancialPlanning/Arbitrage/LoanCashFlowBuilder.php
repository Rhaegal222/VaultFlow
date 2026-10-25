<?php

namespace App\Services\FinancialPlanning\Arbitrage;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Date-exact lender cashflow representation of an explicit signed repayment schedule.
 * No monthly payment is inferred from an advertised TAN or TAEG.
 */
final class LoanCashFlowBuilder
{
    public function build(
        string $originationDate,
        int $principalCents,
        int $upfrontFeesCents,
        array $disbursements,
        array $payments,
        array $otherBorrowerCosts = []
    ): array {
        $this->date($originationDate);
        if ($principalCents <= 0 || $upfrontFeesCents < 0) {
            throw new InvalidArgumentException('Invalid principal or fee');
        }
        $sumDisbursed = 0;
        $rows = [['date' => $originationDate, 'cents' => -$upfrontFeesCents]];
        foreach ($disbursements as $row) {
            $this->date($row['date'] ?? '');
            $amount = $row['cents'] ?? null;
            if (!is_int($amount) || $amount <= 0) {
                throw new InvalidArgumentException('Invalid disbursement');
            }
            $sumDisbursed += $amount;
            $rows[] = ['date' => $row['date'], 'cents' => $amount];
        }
        if ($sumDisbursed !== $principalCents) {
            throw new InvalidArgumentException('Disbursements must equal signed principal');
        }
        foreach ($payments as $row) {
            $this->date($row['date'] ?? '');
            $amount = $row['cents'] ?? null;
            if (!is_int($amount) || $amount <= 0) {
                throw new InvalidArgumentException('Invalid repayment');
            }
            $rows[] = ['date' => $row['date'], 'cents' => -$amount];
        }
        foreach ($otherBorrowerCosts as $row) {
            $this->date($row['date'] ?? '');
            $amount = $row['cents'] ?? null;
            if (!is_int($amount) || $amount < 0) {
                throw new InvalidArgumentException('Invalid borrower fee');
            }
            $rows[] = ['date' => $row['date'], 'cents' => -$amount];
        }
        usort($rows, static fn (array $a, array $b): int => strcmp($a['date'], $b['date']));
        return [
            'borrower_flows' => $rows,
            'total_disbursed_cents' => $sumDisbursed,
            'indicative_effective_annual_cost' => (new DiscountedCashFlow())->xirr($originationDate, $rows),
            'note' => 'Computed borrower IRR is illustrative and is not an official regulatory TAEG without all mandatory disclosure inputs and conventions.',
        ];
    }

    private function date(string $raw): void
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $raw);
        if (!$date || $date->format('Y-m-d') !== $raw) {
            throw new InvalidArgumentException('Invalid YYYY-MM-DD date');
        }
    }
}
