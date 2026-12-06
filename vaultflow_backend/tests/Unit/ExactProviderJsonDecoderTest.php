<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\MarketData\CoinGeckoSimplePriceNormalizer;
use App\Services\FinancialPlanning\MarketData\ExactJsonNumber;
use App\Services\FinancialPlanning\MarketData\ExactProviderJsonDecoder;
use App\Services\FinancialPlanning\MarketData\InstrumentVersion;
use App\Services\FinancialPlanning\MarketData\MarketQuoteRequest;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ExactProviderJsonDecoderTest extends TestCase
{
    public function test_numeric_lexemes_survive_without_floats(): void
    {
        $data = ExactProviderJsonDecoder::decode('{"price":0.123456789012345678,"tiny":1.25e-16,"huge":9007199254740993,"text":"1.20","nested":[true,null,{"a":"escaped \"number\":1.2"}]}');
        self::assertInstanceOf(ExactJsonNumber::class, $data['price']);
        self::assertSame('0.123456789012345678', $data['price']->positiveDecimal());
        self::assertSame('0.000000000000000125', $data['tiny']->positiveDecimal());
        self::assertSame('9007199254740993', $data['huge']->positiveDecimal());
        self::assertSame('1.20', $data['text']);
        self::assertSame([true, null, ['a' => 'escaped "number":1.2']], $data['nested']);
        foreach (['1e-19', '0', '-1', '1e500', '1e31'] as $value) {
            self::assertNull((new ExactJsonNumber($value))->positiveDecimal(), $value);
        }
    }

    public function test_duplicate_keys_and_invalid_documents_rejected(): void
    {
        foreach (['{"a":1,"a":2}', '{"a":1,"\u0061":2}', '{"nested":{"x":1,"x":2}}', 'null', '{"a":}'] as $json) {
            try {
                ExactProviderJsonDecoder::decode($json);
                self::fail('Invalid or ambiguous provider JSON accepted.');
            } catch (InvalidArgumentException) {
                self::assertTrue(true);
            }
        }
    }

    public function test_coingecko_candidate_requires_price_timestamp_and_exact_scope(): void
    {
        $instrument = new InstrumentVersion('synthetic-crypto', 1, 'crypto', 'EUR', 'COINGECKO', 'SYN',
            ['coingecko' => 'synthetic-coin'], 'active', new DateTimeImmutable('2020-01-01T00:00:00Z'),
            new DateTimeImmutable('2020-01-01T00:00:00Z'), 'synthetic-catalog');
        $acquired = new DateTimeImmutable('2020-01-02T00:00:05Z');
        $request = new MarketQuoteRequest($instrument, 'spot', 'delayed', $acquired, $acquired);
        $normalizer = new CoinGeckoSimplePriceNormalizer();
        $data = ExactProviderJsonDecoder::decode('{"synthetic-coin":{"eur":0.123456789012345678,"last_updated_at":1577923200}}');
        $quote = $normalizer->normalize($request, $data, $acquired, 'v1');
        self::assertSame('0.123456789012345678', $quote->price);
        self::assertSame('2020-01-02T00:00:00+00:00', $quote->effectiveAt->format(DATE_ATOM));
        self::assertSame($acquired, $quote->acquiredAt);
        self::assertNull($quote->publishedAt);
        foreach ([
            ['{}', 'missing'],
            ['{"synthetic-coin":{"usd":1}}', 'missing'],
            ['{"synthetic-coin":{"eur":1}}', 'unknown_effective_time'],
            ['{"synthetic-coin":{"eur":0,"last_updated_at":1577923200}}', 'invalid_response'],
            ['{"synthetic-coin":{"eur":"1","last_updated_at":1577923200}}', 'invalid_response'],
            ['{"synthetic-coin":{"eur":1,"last_updated_at":1577923300}}', 'invalid_response'],
        ] as [$json, $reason]) {
            self::assertSame($reason, $normalizer->normalize($request, ExactProviderJsonDecoder::decode($json), $acquired, 'v1')->reason);
        }
        $historical = new MarketQuoteRequest($instrument, 'spot', 'historical', $acquired, $acquired);
        self::assertSame('unsupported', $normalizer->normalize($historical, $data, $acquired, 'v1')->reason);
    }
}
