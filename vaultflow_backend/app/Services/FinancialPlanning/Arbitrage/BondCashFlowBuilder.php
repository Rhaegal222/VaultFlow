<?php

namespace App\Services\FinancialPlanning\Arbitrage;

use DateInterval;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Fixed-coupon bullet bond cashflows from explicit settlement, coupon schedule,
 * dirty execution price and withholding assumptions.
 *
 * Dates of coupon cashflows MUST be supplied by an authoritative provider:
 * no implicit ex-coupon/holiday schedule assumptions.
 */
final class BondCashFlowBuilder
{
    public function build(
        string $settlementDate,
        int $nominalCents,
        int $dirtyPriceCents,
        array $coupons,
        string $maturityDate,
        int $redemptionCents,
        int $transactionFeeCents = 0,
        int $couponWithholdingBps = 1250,
        int $capitalGainsTaxBps = 1250
    ): array {
        $start = $this->date($settlementDate);
        $maturity = $this->date($maturityDate);
        if ($maturity <= $start || $nominalCents <= 0 || $dirtyPriceCents <= 0 ||
            $redemptionCents < 0 || $transactionFeeCents < 0 ||
            $couponWithholdingBps < 0 || $couponWithholdingBps > 10000 ||
            $capitalGainsTaxBps < 0 || $capitalGainsTaxBps > 10000) {
            throw new InvalidArgumentException('Invalid bond details');
        }
        $tax = new CostAndTaxEngine();
        $purchase = $dirtyPriceCents + $transactionFeeCents;
        $flows = [['date' => $settlementDate, 'cents' => -$purchase]];
        $last = $start;
        foreach ($coupons as $coupon) {
            $date = $this->date($coupon['date'] ?? '');
            $gross = $coupon['gross_cents'] ?? null;
            if (!is_int($gross) || $gross < 0 || $date <= $last || $date > $maturity) {
                throw new InvalidArgumentException('Coupons must be positive, ordered and within bond term');
            }
            $flows[] = [
                'date' => $date->format('Y-m-d'),
                'cents' => $tax->afterTaxCoupon($gross, $couponWithholdingBps),
            ];
            $last = $date;
        }
        // This simplified capital gain assumes that dirty purchase price is tax cost.
        // For Italian BTPs real taxable basis may require clean price, accrued interest
        // and disaggio rules: do not mark tax calculation as validated automatically.
        $afterRedemption = $tax->capitalGainAfterTax($redemptionCents, $dirtyPriceCents, $capitalGainsTaxBps);
        $flows[] = ['date' => $maturityDate, 'cents' => $afterRedemption];
        return [
            'flows' => $flows,
            'gross_purchase_cents' => $purchase,
            'estimated_after_tax_redemption_cents' => $afterRedemption,
            'tax_basis_verified' => false,
            'warnings' => ['capital_gain_tax_basis_requires_instrument_specific_validation', 'custody_bollo_not_included'],
        ];
    }

    private function date(string $input): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $input);
        if (!$date || $date->format('Y-m-d') !== $input) {
            throw new InvalidArgumentException('Invalid ISO date');
        }
        return $date;
    }
}
