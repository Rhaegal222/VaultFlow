<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\MarketData\InstrumentRegistry;
use App\Services\FinancialPlanning\MarketData\InstrumentVersion;
use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class InstrumentRegistryTest extends TestCase
{
    private function date(string $day): DateTimeImmutable
    {
        return new DateTimeImmutable($day.'T00:00:00+00:00');
    }

    private function version(string $id, int $version, string $market, string $ticker, string $effective, string $known, string $status = 'active', string $providerId = 'synthetic-1'): InstrumentVersion
    {
        return new InstrumentVersion($id, $version, 'equity', 'EUR', $market, $ticker,
            ['test-provider' => $providerId], $status, $this->date($effective), $this->date($known), 'synthetic-catalog');
    }

    public function test_ticker_scope_and_ambiguous_provider_alias(): void
    {
        $registry = new InstrumentRegistry();
        $registry->append($this->version('instrument-a', 1, 'TEST-A', 'SYN', '2020-01-01', '2020-01-01'));
        $registry->append($this->version('instrument-b', 1, 'TEST-B', 'SYN', '2020-01-01', '2020-01-01'));
        $cutoff = $this->date('2020-01-02');

        self::assertSame('instrument-a', $registry->resolveTicker('TEST-A', 'SYN', $cutoff, $cutoff)?->instrumentId);
        self::assertSame('instrument-b', $registry->resolveTicker('TEST-B', 'SYN', $cutoff, $cutoff)?->instrumentId);
        self::assertNull($registry->resolveTicker('TEST-C', 'SYN', $cutoff, $cutoff));
        $this->expectException(DomainException::class);
        $registry->resolveExternal('test-provider', 'synthetic-1', $cutoff, $cutoff);
    }

    public function test_same_market_collision_is_not_silently_resolved(): void
    {
        $registry = new InstrumentRegistry();
        $registry->append($this->version('instrument-a', 1, 'TEST-A', 'SYN', '2020-01-01', '2020-01-01'));
        $registry->append($this->version('instrument-b', 1, 'TEST-A', 'SYN', '2020-01-01', '2020-01-01', 'active', 'synthetic-2'));
        $cutoff = $this->date('2020-01-02');

        $this->expectException(DomainException::class);
        $registry->resolveTicker('TEST-A', 'SYN', $cutoff, $cutoff);
    }

    public function test_historical_alias_correction_and_delisting(): void
    {
        $registry = new InstrumentRegistry();
        $registry->append($this->version('instrument-a', 1, 'TEST-A', 'OLD', '2020-01-01', '2020-01-01'));
        $registry->append($this->version('instrument-a', 2, 'TEST-A', 'NEW', '2020-02-01', '2020-02-03'));
        $registry->append($this->version('instrument-a', 3, 'TEST-A', 'FIX', '2020-02-01', '2020-02-06'));
        $registry->append($this->version('instrument-a', 4, 'TEST-A', 'FIX', '2020-03-01', '2020-02-20', 'delisted'));

        self::assertNull($registry->asOf('instrument-a', $this->date('2019-12-31'), $this->date('2020-04-01')));
        self::assertSame('OLD', $registry->asOf('instrument-a', $this->date('2020-02-02'), $this->date('2020-02-02'))?->ticker);
        self::assertSame('NEW', $registry->asOf('instrument-a', $this->date('2020-02-02'), $this->date('2020-02-05'))?->ticker);
        self::assertSame('FIX', $registry->asOf('instrument-a', $this->date('2020-02-02'), $this->date('2020-02-06'))?->ticker);
        self::assertSame('active', $registry->asOf('instrument-a', $this->date('2020-02-28'), $this->date('2020-03-02'))?->status);
        self::assertSame('delisted', $registry->asOf('instrument-a', $this->date('2020-03-02'), $this->date('2020-03-02'))?->status);
        self::assertNull($registry->resolveTicker('TEST-A', 'FIX', $this->date('2020-03-02'), $this->date('2020-03-02')));
        $registry->append($this->version('instrument-b', 1, 'TEST-A', 'FIX', '2020-03-02', '2020-03-02', 'active', 'synthetic-2'));
        self::assertSame('instrument-b', $registry->resolveTicker('TEST-A', 'FIX', $this->date('2020-03-02'), $this->date('2020-03-02'))?->instrumentId);
    }

    public function test_duplicate_version_is_rejected_without_mutating_history(): void
    {
        $registry = new InstrumentRegistry();
        $first = $this->version('instrument-a', 1, 'TEST-A', 'SYN', '2020-01-01', '2020-01-02');
        $registry->append($first);
        try {
            $registry->append($first);
            self::fail('Duplicate version was accepted.');
        } catch (InvalidArgumentException) {
            self::assertSame($first, $registry->asOf('instrument-a', $this->date('2020-01-03'), $this->date('2020-01-03')));
        }

        $this->expectException(InvalidArgumentException::class);
        $registry->append($this->version('instrument-a', 2, 'TEST-A', 'SYN', '2020-01-01', '2020-01-01'));
    }

    public function test_invalid_currency_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new InstrumentVersion('instrument-a', 1, 'equity', 'eur', 'TEST-A', null,
            [], 'active', $this->date('2020-01-01'), $this->date('2020-01-01'), 'synthetic-catalog');
    }
}
