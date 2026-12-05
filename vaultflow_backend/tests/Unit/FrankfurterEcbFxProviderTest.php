<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\MarketData\FrankfurterEcbFxProvider;
use App\Services\FinancialPlanning\MarketData\FxRateCandidate;
use App\Services\FinancialPlanning\MarketData\FxRateRequest;
use App\Services\FinancialPlanning\MarketData\MarketDataCapability;
use App\Services\FinancialPlanning\MarketData\MarketDataFailure;
use App\Services\FinancialPlanning\MarketData\MarketDataHttpTransport;
use App\Services\FinancialPlanning\MarketData\MarketDataProviderDefinition;
use App\Services\FinancialPlanning\MarketData\MarketDataProviderGateway;
use App\Services\FinancialPlanning\MarketData\MarketDataProviderRegistry;
use App\Services\FinancialPlanning\MarketData\ProviderHttpClient;
use App\Services\FinancialPlanning\MarketData\ProviderHttpEndpoint;
use App\Services\FinancialPlanning\MarketData\ProviderHttpResponse;
use App\Services\FinancialPlanning\MarketData\ProviderTransportManifest;
use App\Services\FinancialPlanning\MarketData\ProviderTransportStore;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class FrankfurterEcbFxProviderTest extends TestCase
{
    private function fixture(): array
    {
        $manifest = new ProviderTransportManifest(new MarketDataProviderDefinition('frankfurter-ecb','v2',
            [MarketDataCapability::fx('EUR','USD','historical')], 500, 5),
            ['daily_rates' => new ProviderHttpEndpoint('api.frankfurter.dev','/v2/providers/ecb/rates')], 1024);
        $store = new class implements ProviderTransportStore
        {
            public function bind(ProviderTransportManifest $manifest): void {}
            public function acquire(ProviderTransportManifest $manifest): ?MarketDataFailure { return null; }
        };
        $client = new class implements ProviderHttpClient
        {
            public int $calls = 0;
            public string $url = '';
            public string $body = '[{"date":"2020-02-03","base":"EUR","quote":"USD","rate":1.234567890123456789}]';
            public function get(ProviderHttpEndpoint $endpoint, string $url, int $timeoutMilliseconds,
                int $maxResponseBytes, ?string $authentication = null): ProviderHttpResponse|MarketDataFailure
            {
                $this->calls++;
                $this->url = $url;
                return new ProviderHttpResponse(200, $this->body);
            }
        };
        $registry = new MarketDataProviderRegistry();
        $registry->register(new FrankfurterEcbFxProvider($manifest, new MarketDataHttpTransport($store,$client)));

        return [new MarketDataProviderGateway($registry),$client];
    }

    private function request(?string $date = '2020-02-03', string $base = 'EUR', string $quote = 'USD', bool $past = false): FxRateRequest
    {
        return new FxRateRequest($base,$quote,'historical',new DateTimeImmutable('2020-02-04T00:00:00Z'),
            new DateTimeImmutable($past ? '2020-02-04T00:00:00Z' : '+5 minutes'),$date);
    }

    public function test_exact_civil_reference_and_digest_without_invented_publication(): void
    {
        [$gateway,$client] = $this->fixture();
        $rate = $gateway->fx('frankfurter-ecb','v2',$this->request());
        self::assertInstanceOf(FxRateCandidate::class,$rate);
        self::assertSame('1.234567890123456789',$rate->rate);
        self::assertSame('2020-02-03',$rate->referenceOn);
        self::assertNull($rate->effectiveAt);
        self::assertNull($rate->providerAt);
        self::assertNull($rate->publishedAt);
        self::assertEquals($rate->acquiredAt,$rate->knownAt);
        self::assertSame(hash('sha256',$client->body),$rate->responseDigest);
        self::assertSame('https://api.frankfurter.dev/v2/providers/ecb/rates?base=EUR&date=2020-02-03&quotes=USD',$client->url);
        self::assertSame('unsupported',$gateway->fx('frankfurter-ecb','v2',$this->request(null))->reason);
        self::assertSame('unsupported',$gateway->fx('frankfurter-ecb','v2',$this->request(base:'USD',quote:'EUR'))->reason);
        self::assertSame('outside_cutoff',$gateway->fx('frankfurter-ecb','v2',$this->request(past:true))->reason);
        self::assertSame(1,$client->calls);
    }

    public function test_no_fallback_to_previous_date_or_inconsistent_pair(): void
    {
        [$gateway,$client] = $this->fixture();
        foreach ([
            ['[]','missing'],
            ['{}','invalid_response'],
            ['{"0":{"date":"2020-02-03","base":"EUR","quote":"USD","rate":1.2}}','invalid_response'],
            ['{"0":{"date":"2020-02-03","base":"EUR","quote":"USD","rate":1.2},"1":{}}','invalid_response'],
            ['[{"date":"2020-01-31","base":"EUR","quote":"USD","rate":1.2}]','missing'],
            ['[{"date":"2020-02-03","base":"USD","quote":"EUR","rate":1.2}]','invalid_response'],
            ['[{"date":"2020-02-03","base":"EUR","quote":"USD","rate":"1.2"}]','invalid_response'],
            ['[{"date":"2020-02-30","base":"EUR","quote":"USD","rate":1.2}]','invalid_response'],
            ['[{"date":"2020-02-03","base":"EUR","quote":"USD","rate":0}]','invalid_response'],
            ['[{"date":"2020-02-03","base":"EUR","quote":"USD","rate":1.2,"rate":1.3}]','invalid_response'],
            ['[{},{}]','invalid_response'],
        ] as [$body,$reason]) {
            $client->body = $body;
            self::assertSame($reason,$gateway->fx('frankfurter-ecb','v2',$this->request())->reason);
        }
    }

    public function test_list_root_accepts_json_whitespace_without_changing_digest(): void
    {
        [$gateway, $client] = $this->fixture();
        $client->body = " \t\r\n".$client->body;
        $rate = $gateway->fx('frankfurter-ecb', 'v2', $this->request());
        self::assertInstanceOf(FxRateCandidate::class, $rate);
        self::assertSame(hash('sha256', $client->body), $rate->responseDigest);
        self::assertSame('1.234567890123456789', $rate->rate);
    }

    public function test_civil_date_cannot_be_fabricated_as_instant(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $at = new DateTimeImmutable('2020-02-04T00:00:00Z');
        new FxRateCandidate('synthetic','v1','EUR','USD','1.2',$at,null,null,$at,$at,'2020-02-03');
    }
}
