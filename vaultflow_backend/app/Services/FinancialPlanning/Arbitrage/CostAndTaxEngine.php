<?php

namespace App\Services\FinancialPlanning\Arbitrage;

use InvalidArgumentException;

/** Explicitly-configured Italian-style tax/fee calculations, NOT automatic tax advice. */
final class CostAndTaxEngine
{
    /** Rates are basis points, and monetary values integer cents. */
    public function afterTaxCoupon(int $grossCents, int $withholdingBps = 1250): int
    {
        $this->validate($grossCents, $withholdingBps);
        return $grossCents - (int) round($grossCents * $withholdingBps / 10000);
    }

    public function capitalGainAfterTax(int $proceedsCents, int $costBasisCents, int $taxBps = 1250): int
    {
        $this->validate($proceedsCents, $taxBps);
        $this->validate($costBasisCents, 0);
        $gain = $proceedsCents - $costBasisCents;
        return $gain - (int) round(max(0, $gain) * $taxBps / 10000);
    }

    public function annualCustodyCost(int $positionValueCents, int $bolloBps = 20): int
    {
        $this->validate($positionValueCents, $bolloBps);
        return (int) round($positionValueCents * $bolloBps / 10000);
    }

    private function validate(int $amount, int $bps): void
    {
        if ($amount < 0 || $bps < 0 || $bps > 10000) {
            throw new InvalidArgumentException('Amount and rate out of range');
        }
    }
}
