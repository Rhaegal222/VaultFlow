<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use InvalidArgumentException;

final readonly class MarketDataHttpTransport
{
    public function __construct(private ProviderTransportStore $store, private ProviderHttpClient $client) {}

    /** @return array<string|int,mixed>|MarketDataFailure Exact JSON numeric lexemes; adapter-specific schema/decimal validation required. */
    public function get(ProviderTransportManifest $manifest, string $endpointKey, array $parameters): array|MarketDataFailure
    {
        $capture = $this->getCapture($manifest, $endpointKey, $parameters);

        return $capture instanceof MarketDataFailure ? $capture : $capture->data;
    }

    /** Digest binds the bytes received, not the identity or authenticity of their origin. */
    public function getCapture(ProviderTransportManifest $manifest, string $endpointKey, array $parameters, ?string $expectedRoot = null): ProviderJsonCapture|MarketDataFailure
    {
        if ($expectedRoot !== null && ! in_array($expectedRoot, ['list', 'object'], true)) {
            return new MarketDataFailure('invalid_response');
        }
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
        $response = $this->client->get($endpoint, $url, $manifest->definition->timeoutMilliseconds, $manifest->maxResponseBytes, $manifest->authentication);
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
        // PHP arrays erase the distinction between a JSON list and numeric object keys.
        if ($expectedRoot !== null && ! str_starts_with(ltrim($response->body, " \t\r\n"),
            $expectedRoot === 'list' ? '[' : '{')) {
            return new MarketDataFailure('invalid_response');
        }
        try {
            return new ProviderJsonCapture(ExactProviderJsonDecoder::decode($response->body), hash('sha256', $response->body));
        } catch (InvalidArgumentException) {
            return new MarketDataFailure('invalid_response');
        }
    }
}
