<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** Explicitly constructed candidate adapter; no service-provider registration or live activation. */
final readonly class CoinGeckoMarketQuoteProvider implements MarketQuoteProvider
{
    public function __construct(private ProviderTransportManifest $manifest, private MarketDataHttpTransport $transport)
    {
        if ($manifest->authentication !== 'coingecko_demo') {
            throw new InvalidArgumentException('CoinGecko requires scoped Demo authentication.');
        }
        foreach ($manifest->definition->capabilities as $capability) {
            if ($capability->kind !== 'quote' || $capability->assetClass !== 'crypto'
                || $capability->market !== 'COINGECKO' || $capability->quoteType !== 'spot'
                || $capability->delivery !== 'delayed') {
                throw new InvalidArgumentException('Unsupported CoinGecko adapter capability.');
            }
        }
    }

    public function definition(): MarketDataProviderDefinition
    {
        return $this->manifest->definition;
    }

    public function quote(MarketQuoteRequest $request): PointInTimeQuote|MarketDataFailure
    {
        $id = $request->instrument->externalIdentifiers['coingecko'] ?? null;
        if (! $this->definition()->supports($request->capability) || $request->instrument->status !== 'active'
            || $id === null || ! preg_match('/^[a-z0-9][a-z0-9-]{0,127}$/D', $id)) {
            return new MarketDataFailure('unsupported');
        }
        if (new DateTimeImmutable('now', new DateTimeZone('UTC')) > $request->knowledgeCutoff) {
            return new MarketDataFailure('outside_cutoff');
        }
        $data = $this->transport->get($this->manifest, 'simple_price', [
            'ids' => $id,
            'vs_currencies' => strtolower($request->instrument->currency),
            'include_last_updated_at' => 'true',
            'precision' => 'full',
        ]);
        if ($data instanceof MarketDataFailure) {
            return $data;
        }
        $acquiredAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));

        return (new CoinGeckoSimplePriceNormalizer())->normalize($request, $data, $acquiredAt, $this->definition()->version);
    }
}
