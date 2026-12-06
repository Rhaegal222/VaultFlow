<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\MarketData\CurlProviderHttpClient;
use App\Services\FinancialPlanning\MarketData\MarketDataCapability;
use App\Services\FinancialPlanning\MarketData\MarketDataFailure;
use App\Services\FinancialPlanning\MarketData\MarketDataHttpTransport;
use App\Services\FinancialPlanning\MarketData\MarketDataProviderDefinition;
use App\Services\FinancialPlanning\MarketData\ProviderHttpClient;
use App\Services\FinancialPlanning\MarketData\ProviderHttpEndpoint;
use App\Services\FinancialPlanning\MarketData\ProviderHttpResponse;
use App\Services\FinancialPlanning\MarketData\ProviderTransportManifest;
use App\Services\FinancialPlanning\MarketData\ProviderTransportStore;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MarketDataHttpTransportTest extends TestCase
{
    private function manifest(int $bytes = 128): ProviderTransportManifest
    {
        return new ProviderTransportManifest(new MarketDataProviderDefinition('synthetic-feed', 'v1',
            [MarketDataCapability::fx('EUR', 'USD', 'historical')], 400, 5),
            ['rate' => new ProviderHttpEndpoint('market.example.test', '/v1/rates')], $bytes);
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
            public ProviderHttpResponse|MarketDataFailure $result;
            public function get(ProviderHttpEndpoint $endpoint, string $url, int $timeoutMilliseconds, int $maxResponseBytes, ?string $authentication = null): ProviderHttpResponse|MarketDataFailure
            {
                $this->calls++;
                $this->request = [$url, $timeoutMilliseconds, $maxResponseBytes];
                return $this->result;
            }
        };
        $client->result = new ProviderHttpResponse(200, '{"rate":"1.123456789012345678"}');

        return [new MarketDataHttpTransport($store, $client), $store, $client];
    }

    public function test_exact_endpoint_and_bounds_reach_transport_without_automatic_retry(): void
    {
        [$transport, $store, $client] = $this->components();
        $result = $transport->get($this->manifest(), 'rate', ['z' => 'EUR/USD', 'a' => 'A+B']);
        self::assertSame(['rate' => '1.123456789012345678'], $result);
        self::assertSame(['https://market.example.test/v1/rates?a=A%2BB&z=EUR%2FUSD', 400, 128], $client->request);
        self::assertSame(1, $store->calls);
        self::assertSame(1, $client->calls);
        self::assertSame('unsupported', $transport->get($this->manifest(), 'other', [])->reason);
        self::assertSame('invalid_response', $transport->get($this->manifest(), 'rate', ['bad' => 'x&next=y'])->reason);
        self::assertSame(1, $store->calls);
        $store->failure = new MarketDataFailure('rate_limited');
        self::assertSame($store->failure, $transport->get($this->manifest(), 'rate', []));
        self::assertSame(1, $client->calls);
    }

    #[DataProvider('statuses')]
    public function test_http_statuses_map_to_sanitized_failures(int $status, string $reason, ?int $retry): void
    {
        [$transport, , $client] = $this->components();
        $client->result = new ProviderHttpResponse($status, 'synthetic diagnostic must not escape', 11);
        $failure = $transport->get($this->manifest(), 'rate', []);
        self::assertInstanceOf(MarketDataFailure::class, $failure);
        self::assertSame($reason, $failure->reason);
        self::assertSame($retry, $failure->retryAfterSeconds);
        self::assertSame(1, $client->calls);
    }

    public static function statuses(): iterable
    {
        yield [302, 'invalid_response', null];
        yield [401, 'authentication', null];
        yield [403, 'authentication', null];
        yield [404, 'missing', null];
        yield [429, 'rate_limited', 11];
        yield [503, 'temporarily_unavailable', 11];
        yield [500, 'temporarily_unavailable', null];
    }

    public function test_invalid_json_and_oversize_response_fail_closed(): void
    {
        [$transport, , $client] = $this->components();
        foreach (['{', 'null', str_repeat('x', 129)] as $body) {
            $client->result = new ProviderHttpResponse(200, $body);
            self::assertSame('invalid_response', $transport->get($this->manifest(), 'rate', [])->reason);
        }
        $client->result = new MarketDataFailure('timeout');
        self::assertSame($client->result, $transport->get($this->manifest(), 'rate', []));
        self::assertSame(4, $client->calls);
    }

    #[DataProvider('invalidEndpoints')]
    public function test_endpoint_disallows_dynamic_and_unsafe_url_parts(string $host, string $path): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ProviderHttpEndpoint($host, $path);
    }

    public static function invalidEndpoints(): iterable
    {
        yield ['127.0.0.1', '/data'];
        yield ['market.example.test:443', '/data'];
        yield ['user@market.example.test', '/data'];
        yield ['market.example.test', '//other'];
        yield ['market.example.test', '/data/../secret'];
        yield ['market.example.test', '/data?x=y'];
        yield ['market.example.test', '/data%2fother'];
    }

    public function test_network_address_policy_rejects_nonpublic_ipv4_and_ipv6(): void
    {
        foreach (['127.0.0.1', '10.0.0.1', '169.254.169.254', '100.64.0.1', '192.168.0.1',
            '0.0.0.0', '224.1.1.1', '240.0.0.1', '192.0.2.1', '::1', '::ffff:127.0.0.1'] as $address) {
            self::assertFalse(CurlProviderHttpClient::isPublicIpv4($address), $address);
        }
        self::assertTrue(CurlProviderHttpClient::isPublicIpv4('8.8.8.8'));
    }


    public function test_native_client_refuses_unpinned_or_nonpublic_destination_without_credentials(): void
    {
        self::assertTrue(extension_loaded('curl') && function_exists('curl_init'), 'Native transport coverage requires ext-curl.');
        $endpoint = new ProviderHttpEndpoint('api.coingecko.com', '/api/v3/simple/price');
        $credentials = new class implements \App\Services\FinancialPlanning\MarketData\ProviderCredentialSource {
            public int $calls = 0;
            public function coinGeckoDemo(): ?string
            {
                $this->calls++;
                return null;
            }
        };
        foreach ([[], ['api.coingecko.com'=>'127.0.0.1'], ['api.coingecko.com'=>'169.254.169.254'],
            ['api.coingecko.com'=>'224.0.0.1'], ['api.coingecko.com'=>'192.0.2.1']] as $pins) {
            $client = new CurlProviderHttpClient($pins, $credentials);
            $result = $client->get($endpoint, $endpoint->url([]), 100, 128, 'coingecko_demo');
            self::assertInstanceOf(MarketDataFailure::class, $result);
            self::assertSame('temporarily_unavailable', $result->reason);
        }
        self::assertSame(0, $credentials->calls);
    }

    public function test_native_client_rejects_mismatched_destination_before_network(): void
    {
        self::assertTrue(extension_loaded('curl') && function_exists('curl_init'), 'Native transport coverage requires ext-curl.');
        $endpoint = new ProviderHttpEndpoint('market.example.test', '/v1/rates');
        $client = new CurlProviderHttpClient(['market.example.test'=>'8.8.8.8']);
        foreach (['https://market.example.test/v1/rates/extra',
            'https://market.example.test/v1/rates?x=1#fragment',
            'https://other.example.test/v1/rates',
            'http://market.example.test/v1/rates'] as $url) {
            $result = $client->get($endpoint, $url, 100, 128);
            self::assertInstanceOf(MarketDataFailure::class, $result);
            self::assertSame('invalid_response', $result->reason);
        }
    }

    public function test_fingerprint_covers_configuration_without_order_dependency(): void
    {
        $a = $this->manifest();
        $b = $this->manifest(129);
        self::assertNotSame($a->fingerprint(), $b->fingerprint());
        $cap = MarketDataCapability::quote('equity', 'TEST-A', 'EUR', 'spot', 'delayed');
        $fx = MarketDataCapability::fx('EUR', 'USD', 'historical');
        $left = new ProviderTransportManifest(new MarketDataProviderDefinition('synthetic-feed', 'v1', [$cap, $fx], 400, 5),
            ['a' => new ProviderHttpEndpoint('market.example.test', '/a'), 'b' => new ProviderHttpEndpoint('market.example.test', '/b')], 128);
        $right = new ProviderTransportManifest(new MarketDataProviderDefinition('synthetic-feed', 'v1', [$fx, $cap], 400, 5),
            array_reverse($left->endpoints, true), 128);
        self::assertSame($left->fingerprint(), $right->fingerprint());
    }
}
