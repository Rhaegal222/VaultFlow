<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\MarketData\PointInTimeQuote;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PointInTimeQuoteTest extends TestCase
{
    private function quote(?string $price, ?string $effective = '2020-01-01T10:00:00Z'): PointInTimeQuote
    {
        return new PointInTimeQuote('instrument-a', 1, 'test-provider', 'v1', 'EUR', $price,
            $effective === null ? null : new DateTimeImmutable($effective), null, null,
            new DateTimeImmutable('2020-01-01T10:05:00Z'), new DateTimeImmutable('2020-01-01T10:06:00Z'), 'spot');
    }

    public function test_knowledge_cutoff_and_effective_freshness_are_independent(): void
    {
        $quote = $this->quote('1.000000000000000001');
        self::assertSame('1.000000000000000001', $quote->price);
        self::assertSame('not_known_at_cutoff', $quote->availabilityAt(new DateTimeImmutable('2020-01-01T10:05:00Z'), new DateTimeImmutable('2020-01-01T10:05:59Z'), 600));
        self::assertSame('fresh', $quote->availabilityAt(new DateTimeImmutable('2020-01-01T10:10:00Z'), new DateTimeImmutable('2020-01-01T10:10:00Z'), 600));
        self::assertSame('stale', $quote->availabilityAt(new DateTimeImmutable('2020-01-01T10:10:00.001Z'), new DateTimeImmutable('2020-01-01T10:10:01Z'), 600));
        self::assertSame('not_known_at_cutoff', $quote->availabilityAt(new DateTimeImmutable('2020-01-01T09:59:00Z'), new DateTimeImmutable('2020-01-01T10:10:00Z'), 600));
    }

    public function test_missing_price_and_unknown_effective_time_are_distinct(): void
    {
        $cutoff = new DateTimeImmutable('2020-01-01T10:10:00Z');
        self::assertSame('missing', $this->quote(null)->availabilityAt($cutoff, $cutoff, 600));
        self::assertSame('unknown_effective_time', $this->quote('2.5', null)->availabilityAt($cutoff, $cutoff, 600));
    }

    #[DataProvider('invalidPrices')]
    public function test_invalid_prices_are_rejected(string $price): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->quote($price);
    }

    public static function invalidPrices(): iterable
    {
        foreach (['0', '0.000', '-1', 'NaN', 'INF', '1e3', '1.0000000000000000001', ' 1'] as $price) {
            yield [$price];
        }
    }

    public function test_freshness_uses_elapsed_time_through_daylight_saving_transition(): void
    {
        $effective = (new DateTimeImmutable('2020-10-25T00:30:00Z'))->setTimezone(new \DateTimeZone('Europe/Rome'));
        $acquired = new DateTimeImmutable('2020-10-25T00:31:00Z');
        $quote = new PointInTimeQuote('instrument-a', 1, 'test-provider', 'v1', 'EUR', '1',
            $effective, null, null, $acquired, $acquired, 'spot');
        $boundary = new DateTimeImmutable('2020-10-25T01:30:00Z');
        $later = new DateTimeImmutable('2020-10-25T01:45:00Z');

        self::assertSame('fresh', $quote->availabilityAt($boundary, $boundary, 3600));
        self::assertSame('stale', $quote->availabilityAt($later, $later, 3600));
    }

    public function test_future_effective_time_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->quote('1', '2020-01-01T10:06:00Z');
    }
}
