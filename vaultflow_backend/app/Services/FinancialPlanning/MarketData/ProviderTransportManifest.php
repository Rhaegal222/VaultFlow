<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use InvalidArgumentException;

/** Version-controlled deployment manifest; endpoint changes require a new adapter version. */
final readonly class ProviderTransportManifest
{
    /** @param array<string,ProviderHttpEndpoint> $endpoints */
    public function __construct(
        public MarketDataProviderDefinition $definition,
        public array $endpoints,
        public int $maxResponseBytes,
        public ?string $authentication = null,
    ) {
        if ($endpoints === [] || count($endpoints) > 32 || $maxResponseBytes < 1 || $maxResponseBytes > 4194304
            || $definition->requestsPerMinute === null
            || ($authentication !== null && $authentication !== 'coingecko_demo')) {
            throw new InvalidArgumentException('Invalid bounded transport manifest.');
        }
        foreach ($endpoints as $key => $endpoint) {
            if (! is_string($key) || ! preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $key) || ! $endpoint instanceof ProviderHttpEndpoint) {
                throw new InvalidArgumentException('Invalid endpoint manifest.');
            }
        }
        if ($authentication === 'coingecko_demo' && ($definition->id !== 'coingecko' || count($endpoints) !== 1
            || ! isset($endpoints['simple_price']) || $endpoints['simple_price']->host !== 'api.coingecko.com'
            || $endpoints['simple_price']->path !== '/api/v3/simple/price')) {
            throw new InvalidArgumentException('Authentication scope does not match provider endpoint.');
        }
    }

    public function fingerprint(): string
    {
        $capabilities = array_map(static fn (MarketDataCapability $c): string => $c->key(), $this->definition->capabilities);
        sort($capabilities, SORT_STRING);
        $endpoints = [];
        foreach ($this->endpoints as $key => $endpoint) {
            $endpoints[$key] = [$endpoint->host, $endpoint->path];
        }
        ksort($endpoints, SORT_STRING);

        $payload = [
            'schema' => 1, 'provider' => $this->definition->id, 'version' => $this->definition->version,
            'capabilities' => $capabilities, 'timeout_ms' => $this->definition->timeoutMilliseconds,
            'requests_per_minute' => $this->definition->requestsPerMinute, 'response_bytes' => $this->maxResponseBytes,
            'endpoints' => $endpoints,
        ];
        if ($this->authentication !== null) {
            $payload['authentication'] = $this->authentication;
        }

        return hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
    }
}
