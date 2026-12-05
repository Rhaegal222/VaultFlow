<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\FinancialPlanning\MarketData\InstrumentCatalogRepository;
use App\Services\FinancialPlanning\MarketData\InstrumentVersion;
use DateTimeImmutable;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

final class InstrumentCatalogRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private function date(string $value): DateTimeImmutable
    {
        return new DateTimeImmutable($value);
    }

    private function metadata(string $id = 'synthetic-a', int $version = 1, string $ticker = 'OLD', string $market = 'TEST-A', string $effective = '2020-01-01T00:00:00Z', string $known = '2020-01-02T00:00:00Z', string $status = 'active', array $aliases = ['test-provider' => 'external-a']): InstrumentVersion
    {
        return new InstrumentVersion($id, $version, 'equity', 'EUR', $market, $ticker, $aliases, $status,
            $this->date($effective), $this->date($known), 'synthetic-catalog');
    }

    public function test_persistent_replay_and_conflicting_revision(): void
    {
        $repo = new InstrumentCatalogRepository();
        $first = $this->metadata(aliases: ['test-provider' => 'external-a', 'test-venue' => 'a']);
        self::assertTrue($repo->record($first));
        $fresh = new InstrumentCatalogRepository();
        self::assertFalse($fresh->record($this->metadata(aliases: ['test-venue' => 'a', 'test-provider' => 'external-a'])));
        self::assertEquals($first, $fresh->asOf('synthetic-a', $this->date('2020-02-01'), $this->date('2020-02-01')));
        try {
            $fresh->record($this->metadata(ticker: 'CONFLICT'));
            self::fail('Conflicting replay accepted.');
        } catch (InvalidArgumentException) {
            $this->assertDatabaseCount('instrument_catalog_versions', 1);
        }

        $this->expectException(InvalidArgumentException::class);
        $fresh->record($this->metadata(version: 3));
    }

    public function test_numeric_identifiers_are_exact_and_equivalent_timezone_replay_is_idempotent(): void
    {
        $repo = new InstrumentCatalogRepository();
        $repo->record($this->metadata(ticker: '001', aliases: ['test-provider' => '007']));
        self::assertFalse($repo->record($this->metadata(ticker: '001', effective: '2020-01-01T01:00:00+01:00', known: '2020-01-02T01:00:00+01:00', aliases: ['test-provider' => '007'])));

        foreach ([
            $this->metadata(ticker: '1', aliases: ['test-provider' => '007']),
            $this->metadata(ticker: '001', aliases: ['test-provider' => '7']),
        ] as $conflict) {
            try {
                $repo->record($conflict);
                self::fail('Distinct numeric-looking identifier accepted as replay.');
            } catch (InvalidArgumentException) {
                $this->assertDatabaseCount('instrument_catalog_versions', 1);
            }
        }
        $cutoff = $this->date('2020-02-01');
        self::assertNull($repo->resolveTicker('TEST-A', '1', $cutoff, $cutoff));
        self::assertNull($repo->resolveExternal('test-provider', '7', $cutoff, $cutoff));
        self::assertSame('001', $repo->resolveTicker('TEST-A', '001', $cutoff, $cutoff)?->ticker);
    }

    public function test_temporal_selection_does_not_resurrect_retired_aliases(): void
    {
        $repo = new InstrumentCatalogRepository();
        $repo->record($this->metadata());
        $repo->record($this->metadata(version: 2, ticker: 'NEW', effective: '2020-02-01T00:00:00Z', known: '2020-02-03T00:00:00Z', aliases: ['test-provider' => 'external-b']));
        $repo->record($this->metadata(version: 3, ticker: 'FIX', effective: '2020-02-01T00:00:00Z', known: '2020-02-06T00:00:00Z', aliases: ['test-provider' => 'external-b']));
        $repo->record($this->metadata(version: 4, ticker: 'FIX', effective: '2020-03-01T00:00:00Z', known: '2020-02-20T00:00:00Z', status: 'delisted', aliases: ['test-provider' => 'external-b']));
        $effective = $this->date('2020-02-02');
        self::assertSame('OLD', $repo->asOf('synthetic-a', $effective, $this->date('2020-02-02'))?->ticker);
        self::assertSame('NEW', $repo->asOf('synthetic-a', $effective, $this->date('2020-02-05'))?->ticker);
        $known = $this->date('2020-02-06');
        self::assertSame('FIX', $repo->asOf('synthetic-a', $effective, $known)?->ticker);
        self::assertNull($repo->resolveTicker('TEST-A', 'OLD', $effective, $known));
        self::assertNull($repo->resolveExternal('test-provider', 'external-a', $effective, $known));
        self::assertSame('synthetic-a', $repo->resolveExternal('test-provider', 'external-b', $effective, $known)?->instrumentId);
        $later = $this->date('2020-03-02');
        self::assertSame('delisted', $repo->asOf('synthetic-a', $later, $later)?->status);
        self::assertNull($repo->resolveTicker('TEST-A', 'FIX', $later, $later));
        $repo->record($this->metadata(id: 'synthetic-b', ticker: 'FIX', effective: '2020-03-02T00:00:00Z', known: '2020-03-02T00:00:00Z'));
        self::assertSame('synthetic-b', $repo->resolveTicker('TEST-A', 'FIX', $later, $later)?->instrumentId);
    }

    public function test_market_and_provider_scope_and_ambiguity(): void
    {
        $repo = new InstrumentCatalogRepository();
        $repo->record($this->metadata());
        $repo->record($this->metadata(id: 'synthetic-b', market: 'TEST-B', aliases: ['other-provider' => 'external-a']));
        $cutoff = $this->date('2020-02-01');
        self::assertSame('synthetic-a', $repo->resolveTicker('TEST-A', 'OLD', $cutoff, $cutoff)?->instrumentId);
        self::assertSame('synthetic-b', $repo->resolveTicker('TEST-B', 'OLD', $cutoff, $cutoff)?->instrumentId);
        self::assertSame('synthetic-b', $repo->resolveExternal('other-provider', 'external-a', $cutoff, $cutoff)?->instrumentId);
        $repo->record($this->metadata(id: 'synthetic-c'));
        try {
            $repo->resolveTicker('TEST-A', 'OLD', $cutoff, $cutoff);
            self::fail('Ambiguous ticker accepted.');
        } catch (DomainException) {
            self::assertTrue(true);
        }
        $this->expectException(DomainException::class);
        $repo->resolveExternal('test-provider', 'external-a', $cutoff, $cutoff);
    }

    public function test_recorded_cutoff_is_distinct_from_claimed_knowledge(): void
    {
        $repo = new InstrumentCatalogRepository();
        $before = $this->date('2021-01-01');
        $repo->record($this->metadata());
        $recorded = $this->date(DB::table('instrument_catalog_versions')->value('recorded_at'));
        self::assertGreaterThan($before, $recorded);
        self::assertNotNull($repo->asOf('synthetic-a', $before, $before));
        self::assertNull($repo->asOf('synthetic-a', $before, $before, $before));
        self::assertSame(1, $repo->asOf('synthetic-a', $before, $before, $recorded)?->version);
        self::assertNull($repo->resolveExternal('test-provider', 'external-a', $before, $before, $before));
    }

    public function test_database_guards_sequence_metadata_and_immutability(): void
    {
        $repo = new InstrumentCatalogRepository();
        $repo->record($this->metadata());
        $row = (array) DB::table('instrument_catalog_versions')->first();
        foreach ([
            ['version' => 3],
            ['version' => 2, 'known_at' => '2019-01-01T00:00:00Z'],
            ['version' => 2, 'external_identifiers' => '{"test-provider":7}'],
            ['version' => 2, 'external_identifiers' => '[]'],
            ['version' => 2, 'currency' => 'eur'],
            ['version' => 2, 'known_at' => '2099-01-01T00:00:00Z', 'recorded_at' => '2099-01-02T00:00:00Z'],
        ] as $invalid) {
            $this->rejectSql(fn () => DB::table('instrument_catalog_versions')->insert(array_replace($row, $invalid)));
        }
        $this->rejectSql(fn () => DB::table('instrument_catalog_versions')->update(['ticker' => 'CHANGED']));
        $this->rejectSql(fn () => DB::table('instrument_catalog_versions')->delete());
        $this->rejectSql(fn () => DB::statement('TRUNCATE instrument_catalog_versions'), '0A000');
        $this->rejectSql(fn () => DB::statement('TRUNCATE instrument_catalog_versions CASCADE'));
        $this->assertDatabaseCount('instrument_catalog_versions', 1);
        self::assertSame('OLD', DB::table('instrument_catalog_versions')->value('ticker'));
    }

    private function rejectSql(callable $operation, string $sqlState = '23514'): void
    {
        try {
            // Nested transaction provides a savepoint after PostgreSQL rejects a statement.
            DB::transaction($operation);
            self::fail('Invalid direct catalog mutation accepted.');
        } catch (QueryException $error) {
            self::assertSame($sqlState, $error->errorInfo[0]);
        }
    }
}
