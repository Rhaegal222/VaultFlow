<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

/**
 * Read-only candidate boundary. Does not verify provenance, label live data,
 * authorize trades, persist observations, retry or substitute another provider.
 */
final readonly class MarketDataProviderGateway
{
    public function __construct(private MarketDataProviderRegistry $registry) {}

    public function quote(string $id, string $version, MarketQuoteRequest $request): PointInTimeQuote|MarketDataFailure
    {
        $adapter = $this->registry->resolve($id, $version, $request->capability);
        if ($adapter instanceof MarketDataFailure) {
            return $adapter;
        }
        if (! $adapter instanceof MarketQuoteProvider) {
            return new MarketDataFailure('unsupported');
        }
        $result = $adapter->quote($request);
        if ($result instanceof MarketDataFailure) {
            return $result;
        }
        if ($result->provider !== $id || $result->providerVersion !== $version
            || $result->instrumentId !== $request->instrument->instrumentId
            || $result->instrumentVersion !== $request->instrument->version
            || $result->currency !== $request->instrument->currency
            || $result->quoteType !== $request->quoteType) {
            return new MarketDataFailure('invalid_response');
        }
        if ($result->knownAt > $request->knowledgeCutoff
            || ($result->effectiveAt !== null && $result->effectiveAt > $request->effectiveCutoff)) {
            return new MarketDataFailure('outside_cutoff');
        }
        if ($result->effectiveAt !== null && $result->effectiveAt < $request->instrument->effectiveAt) {
            return new MarketDataFailure('invalid_response');
        }
        if ($result->price === null) {
            return new MarketDataFailure('missing');
        }
        if ($result->effectiveAt === null) {
            return new MarketDataFailure('unknown_effective_time');
        }

        return $result;
    }

    public function fx(string $id, string $version, FxRateRequest $request): FxRateCandidate|MarketDataFailure
    {
        $adapter = $this->registry->resolve($id, $version, $request->capability);
        if ($adapter instanceof MarketDataFailure) {
            return $adapter;
        }
        if (! $adapter instanceof FxRateProvider) {
            return new MarketDataFailure('unsupported');
        }
        $result = $adapter->rate($request);
        if ($result instanceof MarketDataFailure) {
            return $result;
        }
        if ($result->provider !== $id || $result->providerVersion !== $version
            || $result->baseCurrency !== $request->baseCurrency || $result->quoteCurrency !== $request->quoteCurrency) {
            return new MarketDataFailure('invalid_response');
        }
        if ($result->knownAt > $request->knowledgeCutoff
            || ($result->effectiveAt !== null && $result->effectiveAt > $request->effectiveCutoff)) {
            return new MarketDataFailure('outside_cutoff');
        }
        if ($request->referenceOn !== null) {
            if ($result->referenceOn !== $request->referenceOn || $result->effectiveAt !== null) {
                return new MarketDataFailure('invalid_response');
            }

            return $result;
        }
        if ($result->effectiveAt === null || $result->referenceOn !== null) {
            return new MarketDataFailure('unknown_effective_time');
        }

        return $result;
    }
}
