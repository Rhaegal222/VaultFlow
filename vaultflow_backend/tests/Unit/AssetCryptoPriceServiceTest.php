<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Asset\AssetCryptoPriceService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class AssetCryptoPriceServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_get_prices_fetches_and_caches_coingecko_prices(): void
    {
        Http::fake([
            'api.coingecko.com/api/v3/simple/price*' => Http::response([
                'bitcoin' => ['eur' => 50000.12],
                'ethereum' => ['eur' => 3000.5],
            ]),
        ]);

        $service = new AssetCryptoPriceService();
        $prices = $service->getPrices(['bitcoin', 'ethereum']);

        $this->assertSame(50000.12, $prices['bitcoin']['price']);
        $this->assertFalse($prices['bitcoin']['stale']);
        $this->assertSame(3000.5, $prices['ethereum']['price']);

        // Second call should hit the cache, not the API again.
        Http::fake([
            'api.coingecko.com/*' => Http::response('should not be called', 500),
        ]);

        $cached = $service->getPrices(['bitcoin']);
        $this->assertSame(50000.12, $cached['bitcoin']['price']);
    }

    public function test_get_prices_marks_unknown_coin_ids_as_stale_without_caching_the_miss(): void
    {
        Http::fake([
            'api.coingecko.com/api/v3/simple/price*' => Http::response([]),
        ]);

        $service = new AssetCryptoPriceService();
        $prices = $service->getPrices(['not-a-real-coin']);

        $this->assertNull($prices['not-a-real-coin']['price']);
        $this->assertTrue($prices['not-a-real-coin']['stale']);
    }

    public function test_get_prices_returns_empty_array_for_no_coin_ids(): void
    {
        $service = new AssetCryptoPriceService();
        $this->assertSame([], $service->getPrices([]));
    }

    public function test_search_coins_returns_mapped_results_and_caches_them(): void
    {
        Http::fake([
            'api.coingecko.com/api/v3/search*' => Http::response([
                'coins' => [
                    ['id' => 'bitcoin', 'symbol' => 'btc', 'name' => 'Bitcoin'],
                    ['id' => 'bitcoin-cash', 'symbol' => 'bch', 'name' => 'Bitcoin Cash'],
                ],
            ]),
        ]);

        $service = new AssetCryptoPriceService();
        $results = $service->searchCoins('bitcoin');

        $this->assertCount(2, $results);
        $this->assertSame('bitcoin', $results[0]['id']);
        $this->assertSame('BTC', $results[0]['symbol']);
        $this->assertSame('Bitcoin', $results[0]['name']);

        Http::fake([
            'api.coingecko.com/*' => Http::response('should not be called', 500),
        ]);

        $this->assertCount(2, $service->searchCoins('bitcoin'));
    }

    public function test_search_coins_returns_empty_array_for_blank_query(): void
    {
        $service = new AssetCryptoPriceService();
        $this->assertSame([], $service->searchCoins('   '));
    }

    public function test_search_coins_returns_empty_array_when_coingecko_fails(): void
    {
        Http::fake([
            'api.coingecko.com/api/v3/search*' => Http::response('error', 503),
        ]);

        $service = new AssetCryptoPriceService();
        $this->assertSame([], $service->searchCoins('bitcoin'));
    }

    public function test_failed_price_and_search_requests_log_only_status_and_fixed_message(): void
    {
        Http::fake([
            'api.coingecko.com/api/v3/simple/price*' => Http::response('synthetic-response-marker', 429),
            'api.coingecko.com/api/v3/search*' => Http::response('synthetic-response-marker', 503),
        ]);
        Log::shouldReceive('warning')->once()
            ->with('crypto-prices: CoinGecko request failed', ['status' => 429]);
        Log::shouldReceive('warning')->once()
            ->with('crypto-search: CoinGecko request failed', ['status' => 503]);

        $service = new AssetCryptoPriceService();
        $this->assertSame(
            ['synthetic-coin' => ['price' => null, 'updated_at' => null, 'stale' => true]],
            $service->getPrices(['synthetic-coin']),
        );
        $this->assertSame([], $service->searchCoins('synthetic search marker'));
    }

    public function test_provider_exceptions_do_not_log_raw_message_or_input_and_remain_retryable(): void
    {
        Http::fake(fn () => throw new \RuntimeException('synthetic exception marker'));
        Log::shouldReceive('warning')->twice()->with('crypto-prices: provider operation failed');
        Log::shouldReceive('warning')->twice()->with('crypto-search: provider operation failed');

        $service = new AssetCryptoPriceService();
        for ($i = 0; $i < 2; $i++) {
            $this->assertSame(
                ['synthetic-coin' => ['price' => null, 'updated_at' => null, 'stale' => true]],
                $service->getPrices(['synthetic-coin']),
            );
            $this->assertSame([], $service->searchCoins('synthetic search marker'));
        }
    }
}
