<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\FinancialPlanning\MarketData\InstrumentCatalogRepository;
use App\Services\FinancialPlanning\MarketData\InstrumentMetadata;
use App\Services\FinancialPlanning\MarketData\InstrumentVersion;
use DateTimeImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

final class InstrumentMetadataPersistenceTest extends TestCase
{
    use RefreshDatabase;

    private function instrument(int $version, InstrumentMetadata $metadata): InstrumentVersion
    {
        return new InstrumentVersion('synthetic-terms', $version, 'bond', 'EUR', 'TEST-A', 'SYN',
            ['isin' => 'ZZ0000000016'], 'active', new DateTimeImmutable('2020-01-01T00:00:00Z'),
            new DateTimeImmutable($version === 1 ? '2020-01-02T00:00:00Z' : '2020-01-05T00:00:00Z'),
            'synthetic-catalog', $metadata);
    }

    private function terms(string $tick = '0.005', string $published = '2020-01-03T12:00:00Z'): InstrumentMetadata
    {
        return new InstrumentMetadata(issuerId: 'issuer-synthetic', quoteConvention: 'percent_of_nominal',
            nominalValue: '100.00', nominalCurrency: 'EUR', quantityScale: 2, tickSize: $tick,
            lotSize: '0.25', contractMultiplier: '2', maturityOn: '2040-02-29',
            expiresAt: new DateTimeImmutable('2040-02-28T10:30:00+01:00'),
            tradingTimezone: 'Europe/Rome', calendarId: 'calendar-synthetic', calendarVersion: 'v3',
            sourceRevision: 'source-v2', evidenceDigest: str_repeat('b', 64),
            publishedAt: new DateTimeImmutable($published));
    }

    public function test_versioned_terms_historical_cutoff_and_exact_replay(): void
    {
        $repo = new InstrumentCatalogRepository();
        $repo->record($this->instrument(1, new InstrumentMetadata()));
        $metadata = $this->terms();
        self::assertTrue($repo->record($this->instrument(2, $metadata)));
        $fresh = new InstrumentCatalogRepository();
        $effective = new DateTimeImmutable('2020-02-01');
        $old = $fresh->resolveExternal('isin', 'ZZ0000000016', $effective, new DateTimeImmutable('2020-01-04'));
        self::assertSame(1, $old?->version);
        self::assertNull($old?->metadata->nominalValue);
        $current = $fresh->resolveExternal('isin', 'ZZ0000000016', $effective, $effective);
        self::assertSame(2, $current?->version);
        self::assertSame($metadata->storage(), $current?->metadata->storage());
        self::assertFalse($fresh->record($this->instrument(2, $this->terms(published: '2020-01-03T13:00:00+01:00'))));
        try {
            $fresh->record($this->instrument(2, $this->terms(tick: '0.006')));
            self::fail('Changed terms accepted as replay.');
        } catch (InvalidArgumentException) {
            $this->assertDatabaseCount('instrument_catalog_versions', 2);
        }
    }

    public function test_direct_database_constraints_reject_incomplete_or_invalid_terms(): void
    {
        $repo = new InstrumentCatalogRepository();
        $repo->record($this->instrument(1, new InstrumentMetadata()));
        $row = (array) DB::table('instrument_catalog_versions')->first();
        $row['version'] = 2;
        $row['known_at'] = '2020-01-05T00:00:00Z';
        foreach ([
            ['external_identifiers' => '{"isin":"ZZ0000000017"}'],
            ['issuer_id' => ' invalid'],
            ['quote_convention' => 'percent_of_nominal'],
            ['nominal_value' => '100'],
            ['tick_size' => '0.00'],
            ['lot_size' => '0.125', 'quantity_scale' => 2],
            ['contract_multiplier' => '1e3'],
            ['trading_timezone' => 'Mars/Olympus'],
            ['calendar_id' => 'calendar-test', 'calendar_version' => 'v1'],
            ['source_revision' => 'v1'],
            ['published_at' => '2020-01-06T00:00:00Z'],
        ] as $invalid) {
            $this->rejectSql(fn () => DB::table('instrument_catalog_versions')->insert(array_replace($row, $invalid)));
        }
        $this->rejectSql(fn () => DB::table('instrument_catalog_versions')->update(['issuer_id' => 'issuer-changed']));
        $this->assertDatabaseCount('instrument_catalog_versions', 1);
    }

    private function rejectSql(callable $operation): void
    {
        try {
            DB::transaction($operation);
            self::fail('Invalid direct metadata mutation accepted.');
        } catch (QueryException $error) {
            self::assertSame('23514', $error->errorInfo[0]);
        }
    }
}
