<?php

namespace App\Services\FinancialPlanning;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Screens externally supplied fixed-income quotes against a cash alternative.
 * Rates are effective annual net basis points and must be computed upstream
 * from real settlement cashflows including taxes and fees.
 * Never stores user balances or embeds current market quotations.
 */
final class BondOpportunityScreenService
{
    public function screen(
        string $asOf,
        string $latestAcceptableMaturity,
        int $cashAlternativeNetYieldBps,
        array $quotes,
        int $maxQuoteAgeDays = 3
    ): array {
        $today = $this->date($asOf);
        $horizon = $this->date($latestAcceptableMaturity);
        if ($horizon <= $today || $cashAlternativeNetYieldBps < -10000 ||
            $cashAlternativeNetYieldBps > 100000 || $maxQuoteAgeDays < 0 ||
            $maxQuoteAgeDays > 365) {
            throw new InvalidArgumentException('Invalid screen horizon or parameters');
        }

        $results = [];
        foreach ($quotes as $quote) {
            $isin = $quote['isin'] ?? null;
            $yield = $quote['net_ytm_bps'] ?? null;
            $currency = $quote['currency'] ?? null;
            if (!is_string($isin) || !preg_match('/^[A-Z]{2}[A-Z0-9]{9}[0-9]$/D', $isin) ||
                !is_int($yield) || $yield <= -10000 || $yield > 100000 ||
                $currency !== 'EUR') {
                throw new InvalidArgumentException('Invalid EUR bond quotation');
            }
            $maturity = $this->date($quote['maturity_date'] ?? '');
            $observed = $this->date($quote['observed_on'] ?? '');
            $age = (int) $observed->diff($today)->format('%r%a');
            $reasons = [];
            if ($age < 0) $reasons[] = 'quote_in_future';
            if ($age > $maxQuoteAgeDays) $reasons[] = 'stale_quote';
            if ($maturity <= $today) $reasons[] = 'already_matured';
            if ($maturity > $horizon) $reasons[] = 'maturity_after_goal';
            if (($quote['cashflows_verified'] ?? false) !== true) $reasons[] = 'yield_not_independently_verified';
            if (($quote['issuer_risk_accepted'] ?? false) !== true) $reasons[] = 'issuer_risk_requires_review';
            if (($quote['can_hold_to_maturity'] ?? false) !== true) $reasons[] = 'liquidity_need_unverified';
            if ($yield <= $cashAlternativeNetYieldBps) $reasons[] = 'no_positive_net_yield_spread';

            $results[] = [
                'isin' => $isin,
                'maturity_date' => $quote['maturity_date'],
                'observed_on' => $quote['observed_on'],
                'annual_net_yield_spread_bps' => $yield - $cashAlternativeNetYieldBps,
                'eligible_for_further_analysis' => $reasons === [],
                'reasons' => $reasons,
                'not_a_purchase_signal' => true,
            ];
        }
        return $results;
    }

    private function date(string $value): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Expected valid YYYY-MM-DD date');
        }
        return $date;
    }
}
