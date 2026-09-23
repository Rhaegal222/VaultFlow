<?php

namespace App\Console\Commands;

use App\Models\Asset;
use App\Services\Crypto\CryptoPriceService;
use Illuminate\Console\Command;

/**
 * Warms the crypto price cache for every coin currently held across all
 * users' CRYPTO assets, so holdings pages load with fresh prices already
 * cached instead of paying the CoinGecko round-trip (and its rate limit)
 * on the first request after the cache expires.
 */
class RefreshCryptoPrices extends Command
{
    protected $signature = 'crypto:refresh-prices';

    protected $description = 'Refresh cached live EUR prices for all held crypto coins';

    public function handle(CryptoPriceService $priceService): int
    {
        $coinIds = Asset::query()
            ->where('type', 'CRYPTO')
            ->whereNotNull('crypto_config')
            ->get()
            ->map(fn (Asset $asset) => $asset->crypto_config['coin_id'] ?? null)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($coinIds)) {
            $this->info('No crypto holdings found, nothing to refresh.');

            return self::SUCCESS;
        }

        $prices = $priceService->getPrices($coinIds);
        $fetched = collect($prices)->filter(fn (array $p) => $p['price'] !== null)->count();

        $this->info(sprintf('Refreshed %d/%d coin price(s).', $fetched, count($coinIds)));

        return self::SUCCESS;
    }
}
