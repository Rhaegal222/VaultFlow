<?php

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;
use InvalidArgumentException;

/** No scraping or rates invented: accepts only an explicit supplier/verified quotation. */
final class MortgageOfferNormalizer
{
    public function normalize(array $offer): array
    {
        foreach (['provider_id', 'product_id', 'observed_on', 'currency', 'purpose', 'rate_type', 'status', 'source_url'] as $key) {
            if (!isset($offer[$key]) || !is_string($offer[$key]) || $offer[$key] === '') {
                throw new InvalidArgumentException("Missing or invalid offer field: {$key}");
            }
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $offer['observed_on']);
        if (!$date || $date->format('Y-m-d') !== $offer['observed_on']) {
            throw new InvalidArgumentException('Invalid observation date');
        }
        if (!in_array($offer['status'], ['indicative', 'personalized', 'binding'], true)) {
            throw new InvalidArgumentException('Unknown offer status');
        }
        if (!in_array($offer['rate_type'], ['fixed', 'variable', 'mixed'], true)) {
            throw new InvalidArgumentException('Unknown rate type');
        }
        if (!in_array($offer['purpose'], ['purchase', 'renovation', 'completion', 'construction', 'other'], true)) {
            throw new InvalidArgumentException('Unknown financing purpose');
        }
        if ($offer['currency'] !== 'EUR' || !filter_var($offer['source_url'], FILTER_VALIDATE_URL) ||
            !in_array(parse_url($offer['source_url'], PHP_URL_SCHEME), ['https'], true)) {
            throw new InvalidArgumentException('Only EUR offers with HTTPS source URLs are supported');
        }
        foreach (['principal_cents', 'upfront_fees_cents', 'monthly_payment_cents', 'duration_months', 'tan_bps', 'taeg_bps'] as $key) {
            if (!isset($offer[$key]) || !is_int($offer[$key]) || $offer[$key] < 0) {
                throw new InvalidArgumentException("Invalid field: {$key}");
            }
        }
        if ($offer['duration_months'] < 1 || $offer['duration_months'] > 600 ||
            $offer['principal_cents'] === 0 || $offer['tan_bps'] > 10000 || $offer['taeg_bps'] > 10000) {
            throw new InvalidArgumentException('Offer out of supported bounds');
        }
        return [
            'provider_id' => $offer['provider_id'],
            'product_id' => $offer['product_id'],
            'observed_on' => $offer['observed_on'],
            'source_url' => $offer['source_url'],
            'currency' => 'EUR',
            'purpose' => $offer['purpose'],
            'rate_type' => $offer['rate_type'],
            'status' => $offer['status'],
            'principal_cents' => $offer['principal_cents'],
            'upfront_fees_cents' => $offer['upfront_fees_cents'],
            'monthly_payment_cents' => $offer['monthly_payment_cents'],
            'duration_months' => $offer['duration_months'],
            'tan_bps' => $offer['tan_bps'],
            'taeg_bps' => $offer['taeg_bps'],
            'eligibility_verified' => $offer['eligibility_verified'] ?? false,
            'conditions' => $offer['conditions'] ?? [],
        ];
    }
}
