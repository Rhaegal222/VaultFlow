<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\MarketData\FxRateCandidate;
use App\Services\FinancialPlanning\MarketData\FxRateProvider;
use App\Services\FinancialPlanning\MarketData\FxRateRequest;
use App\Services\FinancialPlanning\MarketData\InstrumentVersion;
use App\Services\FinancialPlanning\MarketData\MarketDataCapability;
use App\Services\FinancialPlanning\MarketData\MarketDataFailure;
use App\Services\FinancialPlanning\MarketData\MarketDataProviderDefinition;
use App\Services\FinancialPlanning\MarketData\MarketDataProviderGateway;
use App\Services\FinancialPlanning\MarketData\MarketDataProviderRegistry;
use App\Services\FinancialPlanning\MarketData\MarketQuoteProvider;
use App\Services\FinancialPlanning\MarketData\MarketQuoteRequest;
use App\Services\FinancialPlanning\MarketData\PointInTimeQuote;
use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MarketDataProviderArchitectureTest extends TestCase
{
    private function date(string $value = '2020-03-01T10:00:00Z'): DateTimeImmutable
    {
        return new DateTimeImmutable($value);
    }

    private function instrument(string $market = 'TEST-A', string $assetClass = 'equity', string $currency = 'EUR'): InstrumentVersion
    {
        return new InstrumentVersion('synthetic-instrument', 1, $assetClass, $currency, $market, 'SYN',
            [], 'active', $this->date('2020-01-01'), $this->date('2020-01-02'), 'synthetic-catalog');
    }

    private function request(string $delivery = 'historical', string $type = 'spot', ?InstrumentVersion $instrument = null): MarketQuoteRequest
    {
        return new MarketQuoteRequest($instrument ?? $this->instrument(), $type, $delivery, $this->date(), $this->date());
    }

    private function quote(array $changes = []): PointInTimeQuote
    {
        return new PointInTimeQuote(...array_replace([
            'instrumentId' => 'synthetic-instrument', 'instrumentVersion' => 1,
            'provider' => 'synthetic-provider', 'providerVersion' => 'v1', 'currency' => 'EUR', 'price' => '2.123456789012345678',
            'effectiveAt' => $this->date('2020-03-01T09:00:00Z'), 'providerAt' => null, 'publishedAt' => null,
            'acquiredAt' => $this->date('2020-03-01T09:30:00Z'), 'knownAt' => $this->date('2020-03-01T09:31:00Z'),
            'quoteType' => 'spot',
        ], $changes));
    }

    private function fx(array $changes = []): FxRateCandidate
    {
        return new FxRateCandidate(...array_replace([
            'provider' => 'synthetic-provider', 'providerVersion' => 'v1',
            'baseCurrency' => 'EUR', 'quoteCurrency' => 'USD', 'rate' => '1.234567890123456789',
            'effectiveAt' => $this->date('2020-03-01T09:00:00Z'), 'providerAt' => null, 'publishedAt' => null,
            'acquiredAt' => $this->date('2020-03-01T09:30:00Z'), 'knownAt' => $this->date('2020-03-01T09:31:00Z'),
        ], $changes));
    }

    private function provider(string $version = 'v1'): SyntheticMarketDataProvider
    {
        return new SyntheticMarketDataProvider(new MarketDataProviderDefinition('synthetic-provider', $version, [
            MarketDataCapability::quote('equity', 'TEST-A', 'EUR', 'spot', 'historical'),
            MarketDataCapability::quote('bond', 'TEST-A', 'EUR', 'clean', 'delayed'),
            MarketDataCapability::fx('EUR', 'USD', 'historical'),
        ], 500, 60), $this->quote(), $this->fx());
    }

    public function test_registry_exact_versions_and_capabilities(): void
    {
        $registry = new MarketDataProviderRegistry();
        $v2 = $this->provider('v2');
        $v1 = $this->provider();
        $registry->register($v2);
        $registry->register($v1);
        self::assertSame(['v1', 'v2'], array_map(static fn ($d) => $d->version, $registry->capabilityMatrix()));
        self::assertSame($v1, $registry->resolve('synthetic-provider', 'v1', $this->request()->capability));
        self::assertSame($v2, $registry->resolve('synthetic-provider', 'v2', $this->request()->capability));
        self::assertSame('unregistered', $registry->resolve('synthetic-provider', 'latest', $this->request()->capability)->reason);
        foreach ([
            $this->request(delivery: 'realtime'), $this->request(type: 'ask'),
            $this->request(instrument: $this->instrument(market: 'TEST-B')),
            $this->request(instrument: $this->instrument(assetClass: 'crypto')),
            $this->request(instrument: $this->instrument(currency: 'USD')),
        ] as $unsupported) {
            self::assertSame('unsupported', $registry->resolve('synthetic-provider', 'v1', $unsupported->capability)->reason);
        }
        self::assertSame($v1, $registry->resolve('synthetic-provider', 'v1',
            $this->request('delayed', 'clean', $this->instrument(assetClass: 'bond'))->capability));
        self::assertSame(0, $v1->calls);
        $this->expectException(DomainException::class);
        $registry->register($this->provider());
    }

    public function test_adapter_cannot_advertise_unimplemented_port(): void
    {
        $adapter = new class implements MarketQuoteProvider
        {
            public function definition(): MarketDataProviderDefinition
            {
                return new MarketDataProviderDefinition('synthetic-quote-only', 'v1', [
                    MarketDataCapability::fx('EUR', 'USD', 'historical'),
                ], 500);
            }

            public function quote(MarketQuoteRequest $request): PointInTimeQuote|MarketDataFailure
            {
                return new MarketDataFailure('missing');
            }
        };
        $this->expectException(InvalidArgumentException::class);
        (new MarketDataProviderRegistry())->register($adapter);
    }

    public function test_quote_gateway_rejects_mismatch_and_future_data(): void
    {
        $provider = $this->provider();
        $registry = new MarketDataProviderRegistry();
        $registry->register($provider);
        $gateway = new MarketDataProviderGateway($registry);
        $request = $this->request();
        self::assertSame($provider->quoteResult, $gateway->quote('synthetic-provider', 'v1', $request));
        self::assertSame('unsupported', $gateway->quote('synthetic-provider', 'v1', $this->request('realtime'))->reason);
        self::assertSame(1, $provider->calls);
        foreach ([
            'instrumentId' => 'other-instrument', 'instrumentVersion' => 2,
            'provider' => 'other-provider', 'providerVersion' => 'v2', 'currency' => 'USD', 'quoteType' => 'ask',
        ] as $field => $value) {
            $provider->quoteResult = $this->quote([$field => $value]);
            self::assertSame('invalid_response', $gateway->quote('synthetic-provider', 'v1', $request)->reason, $field);
        }
        $provider->quoteResult = $this->quote(['knownAt' => $this->date('2020-03-01T10:00:00.000001Z')]);
        self::assertSame('outside_cutoff', $gateway->quote('synthetic-provider', 'v1', $request)->reason);
        $provider->quoteResult = $this->quote(['effectiveAt' => $this->date('2020-03-01T10:01:00Z'),
            'acquiredAt' => $this->date('2020-03-01T10:02:00Z'), 'knownAt' => $this->date('2020-03-01T10:03:00Z')]);
        $laterKnowledge = new MarketQuoteRequest($this->instrument(), 'spot', 'historical', $this->date(), $this->date('2020-03-01T11:00:00Z'));
        self::assertSame('outside_cutoff', $gateway->quote('synthetic-provider', 'v1', $laterKnowledge)->reason);
        $provider->quoteResult = $this->quote(['price' => null]);
        self::assertSame('missing', $gateway->quote('synthetic-provider', 'v1', $request)->reason);
        $provider->quoteResult = $this->quote(['effectiveAt' => null]);
        self::assertSame('unknown_effective_time', $gateway->quote('synthetic-provider', 'v1', $request)->reason);
        $provider->quoteResult = $this->quote(['effectiveAt' => $this->date('2019-12-31')]);
        self::assertSame('invalid_response', $gateway->quote('synthetic-provider', 'v1', $request)->reason);
    }

    public function test_fx_direction_precision_and_failure_are_preserved(): void
    {
        $provider = $this->provider();
        $registry = new MarketDataProviderRegistry();
        $registry->register($provider);
        $gateway = new MarketDataProviderGateway($registry);
        $request = new FxRateRequest('EUR', 'USD', 'historical', $this->date(), $this->date());
        self::assertSame($provider->fxResult, $gateway->fx('synthetic-provider', 'v1', $request));
        self::assertSame('1.234567890123456789', $gateway->fx('synthetic-provider', 'v1', $request)->rate);
        $inverse = new FxRateRequest('USD', 'EUR', 'historical', $this->date(), $this->date());
        self::assertSame('unsupported', $gateway->fx('synthetic-provider', 'v1', $inverse)->reason);
        $provider->fxResult = $this->fx(['baseCurrency' => 'USD', 'quoteCurrency' => 'EUR']);
        self::assertSame('invalid_response', $gateway->fx('synthetic-provider', 'v1', $request)->reason);
        $provider->fxResult = $this->fx(['providerVersion' => 'v2']);
        self::assertSame('invalid_response', $gateway->fx('synthetic-provider', 'v1', $request)->reason);
        $provider->fxResult = $this->fx(['effectiveAt' => null]);
        self::assertSame('unknown_effective_time', $gateway->fx('synthetic-provider', 'v1', $request)->reason);
        $provider->fxResult = $this->fx(['knownAt' => $this->date('2020-03-01T10:00:01Z')]);
        self::assertSame('outside_cutoff', $gateway->fx('synthetic-provider', 'v1', $request)->reason);
        $failure = new MarketDataFailure('rate_limited', 30);
        $provider->fxResult = $failure;
        self::assertSame($failure, $gateway->fx('synthetic-provider', 'v1', $request));
        self::assertTrue($failure->transient());
        self::assertFalse((new MarketDataFailure('authentication'))->transient());
    }

    #[DataProvider('invalidRate')]
    public function test_invalid_exact_rates(string $rate): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->fx(['rate' => $rate]);
    }

    public static function invalidRate(): iterable
    {
        foreach (['0', '-1', '1e2', '0.0000000000000000001', 'NaN'] as $value) {
            yield [$value];
        }
    }

    public function test_duplicate_capability_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $cap = MarketDataCapability::fx('EUR', 'USD', 'historical');
        new MarketDataProviderDefinition('synthetic-provider', 'v1', [$cap, $cap], 500);
    }

    public function test_request_rejects_future_instrument_revision(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new MarketQuoteRequest($this->instrument(), 'spot', 'historical', $this->date('2019-12-31'), $this->date());
    }

    public function test_failure_rejects_raw_diagnostic(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new MarketDataFailure('arbitrary provider error');
    }
}

final class SyntheticMarketDataProvider implements MarketQuoteProvider, FxRateProvider
{
    public int $calls = 0;

    public function __construct(private readonly MarketDataProviderDefinition $manifest,
        public PointInTimeQuote|MarketDataFailure $quoteResult,
        public FxRateCandidate|MarketDataFailure $fxResult) {}

    public function definition(): MarketDataProviderDefinition
    {
        return $this->manifest;
    }

    public function quote(MarketQuoteRequest $request): PointInTimeQuote|MarketDataFailure
    {
        $this->calls++;

        return $this->quoteResult;
    }

    public function rate(FxRateRequest $request): FxRateCandidate|MarketDataFailure
    {
        $this->calls++;

        return $this->fxResult;
    }
}
