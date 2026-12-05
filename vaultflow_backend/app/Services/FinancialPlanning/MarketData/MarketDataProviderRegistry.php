<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DomainException;
use InvalidArgumentException;

/** Runtime registry of explicitly registered adapter versions; no implicit latest or fallback. */
final class MarketDataProviderRegistry
{
    /** @var array<string, array{definition: MarketDataProviderDefinition, adapter: MarketDataProvider}> */
    private array $entries = [];

    public function register(MarketDataProvider $adapter): void
    {
        $definition = $adapter->definition();
        $key = $definition->id.'|'.$definition->version;
        if (isset($this->entries[$key]) || count($this->entries) >= 128) {
            throw new DomainException('Provider version already registered or registry capacity exceeded.');
        }
        foreach ($definition->capabilities as $capability) {
            if (($capability->kind === 'quote' && ! $adapter instanceof MarketQuoteProvider)
                || ($capability->kind === 'fx' && ! $adapter instanceof FxRateProvider)) {
                throw new InvalidArgumentException('Adapter does not implement its declared capability.');
            }
        }
        $this->entries[$key] = ['definition' => $definition, 'adapter' => $adapter];
    }

    public function resolve(string $id, string $version, MarketDataCapability $requested): MarketDataProvider|MarketDataFailure
    {
        $entry = $this->entries[$id.'|'.$version] ?? null;
        if ($entry === null) {
            return new MarketDataFailure('unregistered');
        }
        if (! $entry['definition']->supports($requested)) {
            return new MarketDataFailure('unsupported');
        }

        return $entry['adapter'];
    }

    /** @return list<MarketDataProviderDefinition> Stable manifest order by exact id/version. */
    public function capabilityMatrix(): array
    {
        $entries = $this->entries;
        ksort($entries, SORT_STRING);

        return array_values(array_map(static fn (array $entry) => $entry['definition'], $entries));
    }
}
