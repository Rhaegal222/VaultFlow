<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * CoinGecko aggregate simple-price candidate normalizer. No venue execution price or
 * verified market identity. Demo endpoint contract: docs.coingecko.com/demo/reference/simple-price.
 */
final class CoinGeckoSimplePriceNormalizer
{
    public function normalize(MarketQuoteRequest $request, array $data, DateTimeImmutable $acquiredAt, string $providerVersion): PointInTimeQuote|MarketDataFailure
    {
        $instrument = $request->instrument;
        $id = $instrument->externalIdentifiers['coingecko'] ?? null;
        if ($instrument->assetClass !== 'crypto' || $instrument->market !== 'COINGECKO'
            || $request->quoteType !== 'spot' || $request->delivery !== 'delayed'
            || $id === null || ! preg_match('/^[a-z0-9][a-z0-9-]{0,127}$/D', $id)) {
            return new MarketDataFailure('unsupported');
        }
        if (! array_key_exists($id, $data)) {
            return new MarketDataFailure('missing');
        }
        $entry = $data[$id];
        $currency = strtolower($instrument->currency);
        if (! is_array($entry)) {
            return new MarketDataFailure('invalid_response');
        }
        $number = $entry[$currency] ?? null;
        if ($number === null) {
            return new MarketDataFailure('missing');
        }
        if (! $number instanceof ExactJsonNumber || ($price = $number->positiveDecimal()) === null) {
            return new MarketDataFailure('invalid_response');
        }
        $time = $entry['last_updated_at'] ?? null;
        if ($time === null) {
            return new MarketDataFailure('unknown_effective_time');
        }
        if (! $time instanceof ExactJsonNumber || ($seconds = $time->unixSeconds()) === null) {
            return new MarketDataFailure('invalid_response');
        }
        $effectiveAt = new DateTimeImmutable('@'.$seconds);
        if ($effectiveAt > $acquiredAt || $effectiveAt < $instrument->effectiveAt) {
            return new MarketDataFailure('invalid_response');
        }
        if ($effectiveAt > $request->effectiveCutoff || $acquiredAt > $request->knowledgeCutoff) {
            return new MarketDataFailure('outside_cutoff');
        }
        try {
            return new PointInTimeQuote($instrument->instrumentId, $instrument->version, 'coingecko',
                $providerVersion, $instrument->currency, $price, $effectiveAt, $effectiveAt, null,
                $acquiredAt, $acquiredAt, 'spot');
        } catch (InvalidArgumentException) {
            return new MarketDataFailure('invalid_response');
        }
    }
}
