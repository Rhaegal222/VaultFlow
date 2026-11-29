<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use InvalidArgumentException;
use JsonException;

final readonly class MarketDataHttpTransport
{
    public function __construct(private ProviderTransportStore $store, private ProviderHttpClient $client) {}

    /** @return array<string|int,mixed>|MarketDataFailure JSON data only; decimal fields require adapter-specific validation. */
    public function get(ProviderTransportManifest $manifest, string $endpointKey, array $parameters): array|MarketDataFailure
    {
        $endpoint = $manifest->endpoints[$endpointKey] ?? null;
        if ($endpoint === null) {
            return new MarketDataFailure('unsupported');
        }
        try {
            $url = $endpoint->url($parameters);
        } catch (InvalidArgumentException) {
            return new MarketDataFailure('invalid_response');
        }
        $failure = $this->store->acquire($manifest);
        if ($failure !== null) {
            return $failure;
        }
        $response = $this->client->get($endpoint, $url, $manifest->definition->timeoutMilliseconds, $manifest->maxResponseBytes);
        if ($response instanceof MarketDataFailure) {
            return $response;
        }
        if ($response->status === 429 || $response->status === 503) {
            $retry = $response->retryAfterSeconds;

            return new MarketDataFailure($response->status === 429 ? 'rate_limited' : 'temporarily_unavailable',
                $retry !== null && $retry >= 0 && $retry <= 86400 ? $retry : null);
        }
        if (in_array($response->status, [401, 403], true)) {
            return new MarketDataFailure('authentication');
        }
        if ($response->status === 404) {
            return new MarketDataFailure('missing');
        }
        if ($response->status >= 500 && $response->status <= 599) {
            return new MarketDataFailure('temporarily_unavailable');
        }
        if ($response->status !== 200 || strlen($response->body) > $manifest->maxResponseBytes) {
            return new MarketDataFailure('invalid_response');
        }
        try {
            $data = json_decode($response->body, true, 32, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);

            return is_array($data) ? $data : new MarketDataFailure('invalid_response');
        } catch (JsonException) {
            return new MarketDataFailure('invalid_response');
        }
    }
}
