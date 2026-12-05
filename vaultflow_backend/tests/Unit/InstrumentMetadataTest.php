<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\MarketData\InstrumentMetadata;
use App\Services\FinancialPlanning\MarketData\InstrumentVersion;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InstrumentMetadataTest extends TestCase
{
    public function test_unknown_terms_are_not_defaulted(): void
    {
        $metadata = new InstrumentMetadata();
        self::assertCount(16, $metadata->storage());
        foreach ($metadata->storage() as $value) {
            self::assertNull($value);
        }
    }

    public function test_exact_terms_and_distinct_maturity_expiry_and_publication(): void
    {
        $metadata = new InstrumentMetadata(
            issuerId: 'issuer-synthetic', quoteConvention: 'percent_of_nominal',
            nominalValue: '100.000', nominalCurrency: 'EUR', quantityScale: 3,
            tickSize: '0.000000000000000001', lotSize: '0.1250', contractMultiplier: '3.50',
            maturityOn: '2040-02-29', expiresAt: new DateTimeImmutable('2040-02-28T15:00:00+01:00'),
            tradingTimezone: 'Europe/Rome', calendarId: 'calendar-synthetic', calendarVersion: 'v1',
            sourceRevision: 'terms-v2', evidenceDigest: str_repeat('a', 64),
            publishedAt: new DateTimeImmutable('2020-01-01T12:30:00+01:00'),
        );
        $storage = $metadata->storage();
        self::assertSame('100.000', $storage['nominal_value']);
        self::assertSame('0.000000000000000001', $storage['tick_size']);
        self::assertSame('0.1250', $storage['lot_size']);
        self::assertSame('2040-02-29', $storage['maturity_on']);
        self::assertSame('2040-02-28 14:00:00.000000+00:00', $storage['expires_at']);
        self::assertSame('2020-01-01 11:30:00.000000+00:00', $storage['published_at']);
        self::assertSame($storage, InstrumentMetadata::fromStorage($storage)->storage());
    }

    #[DataProvider('invalidTerms')]
    public function test_invalid_terms_are_rejected(array $args): void
    {
        $this->expectException(InvalidArgumentException::class);
        new InstrumentMetadata(...$args);
    }

    public static function invalidTerms(): iterable
    {
        yield 'issuer' => [['issuerId' => ' issuer']];
        yield 'convention' => [['quoteConvention' => 'guessed']];
        yield 'missing nominal' => [['quoteConvention' => 'percent_of_nominal']];
        yield 'missing currency' => [['nominalValue' => '1']];
        yield 'lowercase currency' => [['nominalValue' => '1', 'nominalCurrency' => 'eur']];
        yield 'zero tick' => [['tickSize' => '0.000']];
        yield 'negative lot' => [['lotSize' => '-1']];
        yield 'scientific notation' => [['contractMultiplier' => '1e3']];
        yield 'too precise' => [['tickSize' => '0.0000000000000000001']];
        yield 'scale range' => [['quantityScale' => 19]];
        yield 'lot scale' => [['lotSize' => '0.125', 'quantityScale' => 2]];
        yield 'invalid maturity' => [['maturityOn' => '2039-02-29']];
        yield 'invalid timezone' => [['tradingTimezone' => 'Mars/Olympus']];
        yield 'timezone offset' => [['tradingTimezone' => '+01:00']];
        yield 'incomplete calendar' => [['tradingTimezone' => 'UTC', 'calendarId' => 'calendar-test']];
        yield 'calendar without timezone' => [['calendarId' => 'calendar-test', 'calendarVersion' => 'v1']];
        yield 'incomplete source' => [['sourceRevision' => 'v1']];
        yield 'invalid digest' => [['sourceRevision' => 'v1', 'evidenceDigest' => 'invalid']];
    }

    public function test_isin_is_syntax_and_checksum_only(): void
    {
        // Artificial prefix and sequence: no claim that an instrument was issued.
        self::assertTrue(InstrumentMetadata::validIsin('ZZ0000000016'));
        self::assertFalse(InstrumentMetadata::validIsin('ZZ0000000017'));
        self::assertFalse(InstrumentMetadata::validIsin('zz0000000016'));
        self::assertFalse(InstrumentMetadata::validIsin('ZZ000000001'));
        $this->expectException(InvalidArgumentException::class);
        $this->instrument(['isin' => 'ZZ0000000017'], new InstrumentMetadata());
    }

    public function test_publication_after_asserted_knowledge_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->instrument([], new InstrumentMetadata(publishedAt: new DateTimeImmutable('2020-01-03T00:00:00Z')));
    }

    private function instrument(array $aliases, InstrumentMetadata $metadata): InstrumentVersion
    {
        return new InstrumentVersion('synthetic-terms', 1, 'bond', 'EUR', 'TEST-A', null,
            $aliases, 'active', new DateTimeImmutable('2020-01-01T00:00:00Z'),
            new DateTimeImmutable('2020-01-02T00:00:00Z'), 'synthetic-catalog', $metadata);
    }
}
