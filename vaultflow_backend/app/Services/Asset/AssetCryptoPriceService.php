<?php

declare(strict_types=1);

namespace App\Services\Asset;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Fetches live EUR spot prices for crypto coins from CoinGecko's free public
 * API (https://api.coingecko.com/api/v3/simple/price, no API key required).
 *
 * Specialized capability of the Asset module (STD-008 §3.1): crypto pricing
 * is asset-type-specific data rather than a standalone module, so it lives
 * alongside AssetService as `[Modulo][Capacita]Service` — mirroring the
 * existing Payslip[Capacita]Service precedent in app/Services/Payslips.
 *
 * Prices are cached per coin id for a few minutes so a holdings page (or the
 * scheduled refresh command) doesn't hammer the API on every request. A
 * failed request or an unknown coin id is deliberately never cached (we use
 * Cache::get/Cache::put rather than Cache::remember), so the next call
 * retries immediately instead of serving a cached null/failure for the
 * whole TTL window.
 */
readonly class AssetCryptoPriceService
{
    private const CACHE_PREFIX = 'crypto:price:eur:';

    private const CACHE_TTL_SECONDS = 300; // 5 minutes

    private const API_URL = 'https://api.coingecko.com/api/v3/simple/price';

    private const SEARCH_API_URL = 'https://api.coingecko.com/api/v3/search';

    private const SEARCH_CACHE_PREFIX = 'crypto:search:eur:';

    private const SEARCH_CACHE_TTL_SECONDS = 600; // 10 minutes

    /**
     * Get current EUR prices for the given CoinGecko coin ids.
     *
     * @param  array<int, string>  $coinIds
     * @return array<string, array{price: float|null, updated_at: ?string, stale: bool}>
     */
    public function getPrices(array $coinIds): array
    {
        $coinIds = array_values(array_unique(array_filter($coinIds)));

        if (empty($coinIds)) {
            return [];
        }

        $result = [];
        $missing = [];

        foreach ($coinIds as $coinId) {
            $cached = Cache::get($this->cacheKey($coinId));

            if ($cached !== null) {
                $result[$coinId] = $cached;
            } else {
                $missing[] = $coinId;
            }
        }

        if (! empty($missing)) {
            foreach ($this->fetchFromApi($missing) as $coinId => $entry) {
                $result[$coinId] = $entry;
            }
        }

        // Any coin id we still don't have a price for (API failed, unknown
        // id, etc.) gets an explicit null/stale placeholder rather than
        // being silently dropped.
        foreach ($coinIds as $coinId) {
            if (! isset($result[$coinId])) {
                $result[$coinId] = ['price' => null, 'updated_at' => null, 'stale' => true];
            }
        }

        return $result;
    }

    /**
     * Get the current EUR price for a single coin id.
     */
    public function getPrice(string $coinId): ?float
    {
        return $this->getPrices([$coinId])[$coinId]['price'] ?? null;
    }

    /**
     * @param  array<int, string>  $coinIds
     * @return array<string, array{price: float, updated_at: string, stale: bool}>
     */
    private function fetchFromApi(array $coinIds): array
    {
        try {
            $response = Http::timeout(10)->get(self::API_URL, [
                'ids' => implode(',', $coinIds),
                'vs_currencies' => 'eur',
            ]);

            if (! $response->successful()) {
                Log::warning('crypto-prices: CoinGecko request failed', [
                    'status' => $response->status(),
                    'coin_ids' => $coinIds,
                ]);

                return [];
            }

            $data = $response->json() ?? [];
            $now = now()->toIso8601String();
            $result = [];

            foreach ($coinIds as $coinId) {
                $price = $data[$coinId]['eur'] ?? null;

                if ($price === null) {
                    // Unknown coin id or CoinGecko omitted it — don't cache
                    // a miss, so it's retried on the next call.
                    continue;
                }

                $entry = [
                    'price' => (float) $price,
                    'updated_at' => $now,
                    'stale' => false,
                ];

                Cache::put($this->cacheKey($coinId), $entry, self::CACHE_TTL_SECONDS);
                $result[$coinId] = $entry;
            }

            return $result;
        } catch (\Throwable $e) {
            Log::warning('crypto-prices: exception fetching from CoinGecko: '.$e->getMessage());

            return [];
        }
    }

    private function cacheKey(string $coinId): string
    {
        return self::CACHE_PREFIX.$coinId;
    }

    /**
     * Search CoinGecko for coin ids/symbols/names matching a free-text
     * query, for the asset form's coin-id autocomplete (no API key
     * required). Results are cached per query for a while since the coin
     * list barely changes and this is typed-as-you-go input.
     *
     * @return array<int, array{id: string, symbol: string, name: string}>
     */
    public function searchCoins(string $query): array
    {
        $query = trim($query);

        if ($query === '') {
            return [];
        }

        $cacheKey = self::SEARCH_CACHE_PREFIX.strtolower($query);
        $cached = Cache::get($cacheKey);

        if ($cached !== null) {
            return $cached;
        }

        try {
            $response = Http::timeout(10)->get(self::SEARCH_API_URL, [
                'query' => $query,
            ]);

            if (! $response->successful()) {
                Log::warning('crypto-search: CoinGecko request failed', [
                    'status' => $response->status(),
                    'query' => $query,
                ]);

                return [];
            }

            $coins = $response->json('coins') ?? [];

            $results = array_map(fn (array $coin) => [
                'id' => $coin['id'] ?? '',
                'symbol' => strtoupper($coin['symbol'] ?? ''),
                'name' => $coin['name'] ?? '',
            ], array_slice($coins, 0, 10));

            Cache::put($cacheKey, $results, self::SEARCH_CACHE_TTL_SECONDS);

            return $results;
        } catch (\Throwable $e) {
            Log::warning('crypto-search: exception searching CoinGecko: '.$e->getMessage());

            return [];
        }
    }
}
