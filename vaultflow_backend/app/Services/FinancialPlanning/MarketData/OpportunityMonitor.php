<?php

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Informational opportunity screening, not financial advice.
 * Never label advertisements or stale data as confirmed arbitrage.
 */
final class OpportunityMonitor
{
    public function screen(array $normalizedOffers, string $asOf, int $maxAgeDays = 7): array
    {
        $now = DateTimeImmutable::createFromFormat('!Y-m-d', $asOf);
        if (!$now || $now->format('Y-m-d') !== $asOf || $maxAgeDays < 0 || $maxAgeDays > 365) {
            throw new InvalidArgumentException('Invalid monitoring date or max age');
        }
        $out = [];
        foreach ($normalizedOffers as $offer) {
            $observed = DateTimeImmutable::createFromFormat('!Y-m-d', $offer['observed_on'] ?? '');
            if (!$observed || $observed->format('Y-m-d') !== $offer['observed_on']) {
                throw new InvalidArgumentException('Offer requires an observed-on date');
            }
            $age = (int) $observed->diff($now)->format('%r%a');
            $reasons = [];
            if ($age < 0) $reasons[] = 'observation_in_future';
            if ($age > $maxAgeDays) $reasons[] = 'stale_data';
            if (($offer['status'] ?? null) !== 'binding') $reasons[] = 'not_binding';
            if (($offer['eligibility_verified'] ?? false) !== true) $reasons[] = 'eligibility_unverified';
            if (!in_array($offer['purpose'] ?? null, ['completion', 'renovation', 'construction', 'purchase'], true)) {
                $reasons[] = 'purpose_unverified';
            }
            $out[] = [
                'provider_id' => $offer['provider_id'] ?? 'unknown',
                'product_id' => $offer['product_id'] ?? 'unknown',
                'observed_on' => $offer['observed_on'],
                'age_days' => $age,
                'status' => $reasons === [] ? 'ready_for_cashflow_comparison' : 'requires_review',
                'reasons' => $reasons,
            ];
        }
        return $out;
    }
}
