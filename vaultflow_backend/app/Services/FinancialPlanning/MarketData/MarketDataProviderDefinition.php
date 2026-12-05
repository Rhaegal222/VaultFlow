<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use InvalidArgumentException;

/** Immutable adapter manifest. Limits are declarations, not enforced transport quotas. */
final readonly class MarketDataProviderDefinition
{
    /** @param list<MarketDataCapability> $capabilities */
    public function __construct(
        public string $id,
        public string $version,
        public array $capabilities,
        public int $timeoutMilliseconds,
        public ?int $requestsPerMinute = null,
    ) {
        if (! preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $id)
            || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,63}$/D', $version)
            || ! array_is_list($capabilities) || count($capabilities) < 1 || count($capabilities) > 1024
            || $timeoutMilliseconds < 1 || $timeoutMilliseconds > 30000
            || ($requestsPerMinute !== null && ($requestsPerMinute < 1 || $requestsPerMinute > 1000000))) {
            throw new InvalidArgumentException('Invalid provider manifest.');
        }
        $seen = [];
        foreach ($capabilities as $capability) {
            if (! $capability instanceof MarketDataCapability || isset($seen[$capability->key()])) {
                throw new InvalidArgumentException('Invalid or duplicate provider capability.');
            }
            $seen[$capability->key()] = true;
        }
    }

    public function supports(MarketDataCapability $requested): bool
    {
        foreach ($this->capabilities as $capability) {
            if ($capability->key() === $requested->key()) {
                return true;
            }
        }

        return false;
    }
}
