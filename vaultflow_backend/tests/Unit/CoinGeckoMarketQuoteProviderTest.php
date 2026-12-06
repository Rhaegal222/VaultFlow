<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\MarketData\CoinGeckoMarketQuoteProvider;
use App\Services\FinancialPlanning\MarketData\CurlProviderHttpClient;
use App\Services\FinancialPlanning\MarketData\InstrumentVersion;
use App\Services\FinancialPlanning\MarketData\MarketDataCapability;
use App\Services\FinancialPlanning\MarketData\MarketDataFailure;
use App\Services\FinancialPlanning\MarketData\MarketDataHttpTransport;
use App\Services\FinancialPlanning\MarketData\MarketDataProviderDefinition;
use App\Services\FinancialPlanning\MarketData\MarketDataProviderGateway;
use App\Services\FinancialPlanning\MarketData\MarketDataProviderRegistry;
use App\Services\FinancialPlanning\MarketData\MarketQuoteRequest;
use App\Services\FinancialPlanning\MarketData\PointInTimeQuote;
use App\Services\FinancialPlanning\MarketData\ProviderCredentialSource;
use App\Services\FinancialPlanning\MarketData\ProviderHttpClient;
use App\Services\FinancialPlanning\MarketData\ProviderHttpEndpoint;
use App\Services\FinancialPlanning\MarketData\ProviderHttpResponse;
use App\Services\FinancialPlanning\MarketData\ProviderTransportManifest;
use App\Services\FinancialPlanning\MarketData\ProviderTransportStore;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class CoinGeckoMarketQuoteProviderTest extends TestCase
{
    private function manifest(?string $auth = 'coingecko_demo', string $host = 'api.coingecko.com'): ProviderTransportManifest
    {
        return new ProviderTransportManifest(new MarketDataProviderDefinition('coingecko', 'v1',
            [MarketDataCapability::quote('crypto', 'COINGECKO', 'EUR', 'spot', 'delayed')], 500, 5),
            ['simple_price' => new ProviderHttpEndpoint($host, '/api/v3/simple/price')], 1024, $auth);
    }

    private function request(string $delivery = 'delayed', string $status = 'active', string $id = 'synthetic-coin', bool $past = false): MarketQuoteRequest
    {
        $instrument = new InstrumentVersion('synthetic-crypto', 1, 'crypto', 'EUR', 'COINGECKO', 'SYN',
            ['coingecko' => $id], $status, new DateTimeImmutable('2020-01-01T00:00:00Z'),
            new DateTimeImmutable('2020-01-01T00:00:00Z'), 'synthetic-catalog');
        $cutoff = new DateTimeImmutable($past ? '2021-01-01T00:00:00Z' : '+5 minutes');

        return new MarketQuoteRequest($instrument, 'spot', $delivery, $cutoff, $cutoff);
    }

    private function components(): array
    {
        $store = new class implements ProviderTransportStore
        {
            public int $calls = 0;
            public ?MarketDataFailure $failure = null;
            public function bind(ProviderTransportManifest $manifest): void {}
            public function acquire(ProviderTransportManifest $manifest): ?MarketDataFailure
            {
                $this->calls++;
                return $this->failure;
            }
        };
        $client = new class implements ProviderHttpClient
        {
            public int $calls = 0;
            public array $request = [];
            public function get(ProviderHttpEndpoint $endpoint, string $url, int $timeoutMilliseconds, int $maxResponseBytes, ?string $authentication = null): ProviderHttpResponse|MarketDataFailure
            {
                $this->calls++;
                $this->request = [$url, $timeoutMilliseconds, $maxResponseBytes, $authentication];

                return new ProviderHttpResponse(200, '{"synthetic-coin":{"eur":0.123456789012345678,"last_updated_at":'.(time() - 60).'}}');
            }
        };
        $provider = new CoinGeckoMarketQuoteProvider($this->manifest(), new MarketDataHttpTransport($store, $client));

        return [$provider, $store, $client];
    }

    public function test_candidate_adapter_uses_exact_manifest_and_server_acquisition_time(): void
    {
        [$provider, $store, $client] = $this->components();
        $registry = new MarketDataProviderRegistry();
        $registry->register($provider);
        $quote = (new MarketDataProviderGateway($registry))->quote('coingecko', 'v1', $this->request());
        self::assertInstanceOf(PointInTimeQuote::class, $quote);
        self::assertSame('0.123456789012345678', $quote->price);
        self::assertLessThan($quote->acquiredAt, $quote->effectiveAt);
        self::assertEquals($quote->acquiredAt, $quote->knownAt);
        self::assertNull($quote->publishedAt);
        self::assertSame(['https://api.coingecko.com/api/v3/simple/price?ids=synthetic-coin&include_last_updated_at=true&precision=full&vs_currencies=eur',
            500, 1024, 'coingecko_demo'], $client->request);
        self::assertSame(1, $store->calls);
        self::assertSame(1, $client->calls);
        foreach ([$this->request('historical'), $this->request(status: 'delisted'), $this->request(id: 'bad/id')] as $request) {
            self::assertSame('unsupported', $provider->quote($request)->reason);
        }
        self::assertSame('outside_cutoff', $provider->quote($this->request(past: true))->reason);
        self::assertSame(1, $client->calls);
        $store->failure = new MarketDataFailure('unregistered');
        self::assertSame('unregistered', $provider->quote($this->request())->reason);
        self::assertSame(1, $client->calls);
    }

    public function test_authentication_scope_changes_manifest_fingerprint(): void
    {
        self::assertNotSame($this->manifest()->fingerprint(), $this->manifest(null)->fingerprint());
        $this->expectException(InvalidArgumentException::class);
        $this->manifest(host: 'market.example.test');
    }

    public function test_native_preflight_never_reads_secret_or_connects_for_unconfigured_destination(): void
    {
        $source = new class implements ProviderCredentialSource
        {
            public int $calls = 0;
            public function coinGeckoDemo(): ?string
            {
                $this->calls++;

                return null;
            }
        };
        $endpoint = new ProviderHttpEndpoint('api.coingecko.com', '/api/v3/simple/price');
        self::assertSame('temporarily_unavailable',
            (new CurlProviderHttpClient([], $source))->get($endpoint, $endpoint->url([]), 100, 128, 'coingecko_demo')->reason);
        self::assertSame('temporarily_unavailable',
            (new CurlProviderHttpClient(['api.coingecko.com' => '127.0.0.1'], $source))->get($endpoint, $endpoint->url([]), 100, 128, 'coingecko_demo')->reason);
        self::assertSame(0, $source->calls);
        // No real connection: missing credential is rejected before curl_init.
        $client = new CurlProviderHttpClient(['api.coingecko.com' => '8.8.8.8', 'market.example.test' => '8.8.8.8'], $source);
        $other = new ProviderHttpEndpoint('market.example.test', '/data');
        self::assertSame('authentication', $client->get($other, $other->url([]), 100, 128, 'coingecko_demo')->reason);
        self::assertSame('invalid_response', $client->get($endpoint, $endpoint->url([]).'?x=y#fragment', 100, 128, 'coingecko_demo')->reason);
        self::assertSame(0, $source->calls);
        self::assertSame('authentication', $client->get($endpoint, $endpoint->url([]), 100, 128, 'coingecko_demo')->reason);
        self::assertSame(1, $source->calls);
    }

    public function test_malformed_secret_and_source_failure_are_sanitized_without_network(): void
    {
        $endpoint = new ProviderHttpEndpoint('api.coingecko.com', '/api/v3/simple/price');
        $source = new class implements ProviderCredentialSource
        {
            public bool $throws = false;
            public function coinGeckoDemo(): ?string
            {
                if ($this->throws) {
                    throw new \RuntimeException('synthetic diagnostic');
                }

                return "invalid\r\nheader";
            }
        };
        $client = new CurlProviderHttpClient(['api.coingecko.com' => '8.8.8.8'], $source);
        self::assertSame('authentication', $client->get($endpoint, $endpoint->url([]), 100, 128, 'coingecko_demo')->reason);
        $source->throws = true;
        self::assertSame('authentication', $client->get($endpoint, $endpoint->url([]), 100, 128, 'coingecko_demo')->reason);
    }
}
