<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\FinancialPlanning\MarketData\InstrumentCatalogRepository;
use App\Services\FinancialPlanning\MarketData\InstrumentVersion;
use App\Services\FinancialPlanning\MarketData\MarketDataCapability;
use App\Services\FinancialPlanning\MarketData\MarketDataProviderDefinition;
use App\Services\FinancialPlanning\MarketData\MarketQuoteCandidateRepository;
use App\Services\FinancialPlanning\MarketData\PointInTimeQuote;
use App\Services\FinancialPlanning\MarketData\PostgresProviderTransportStore;
use App\Services\FinancialPlanning\MarketData\ProviderHttpEndpoint;
use App\Services\FinancialPlanning\MarketData\ProviderTransportManifest;
use DateTimeImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

final class MarketQuoteCandidateRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private function setupCatalog(): ProviderTransportManifest
    {
        (new InstrumentCatalogRepository())->record(new InstrumentVersion('synthetic-market-instrument', 1, 'equity',
            'EUR', 'TEST-A', 'SYN', [], 'active', new DateTimeImmutable('2020-01-01'), new DateTimeImmutable('2020-01-02'), 'synthetic'));
        $manifest = new ProviderTransportManifest(new MarketDataProviderDefinition('synthetic-feed', 'v1',
            [MarketDataCapability::quote('equity', 'TEST-A', 'EUR', 'spot', 'historical')], 400, 2),
            ['quote' => new ProviderHttpEndpoint('market.example.test', '/quote')], 128);
        (new PostgresProviderTransportStore())->bind($manifest);

        return $manifest;
    }

    private function quote(string $price = '2.123456789012345678', string $known = '2020-01-05T00:00:00Z', string $currency = 'EUR'): PointInTimeQuote
    {
        return new PointInTimeQuote('synthetic-market-instrument', 1, 'synthetic-feed', 'v1', $currency, $price,
            new DateTimeImmutable('2020-01-03T00:00:00Z'), null, null, new DateTimeImmutable('2020-01-04T00:00:00Z'),
            new DateTimeImmutable($known), 'spot');
    }

    public function test_exact_capture_replay_and_three_independent_cutoffs(): void
    {
        $manifest = $this->setupCatalog();
        $repo = new MarketQuoteCandidateRepository();
        $first = (string) Str::uuid();
        $second = (string) Str::uuid();
        self::assertTrue($repo->record($first, $manifest, $this->quote()));
        self::assertFalse($repo->record($first, $manifest, $this->quote(known: '2020-01-05T01:00:00+01:00')));
        self::assertTrue($repo->record($second, $manifest, $this->quote('3.00', '2020-01-06T00:00:00Z')));
        $stored = (new MarketQuoteCandidateRepository())->read($first);
        self::assertSame('2.123456789012345678', $stored?->quote->price);
        self::assertSame($manifest->fingerprint(), $stored?->manifestFingerprint);
        $query = fn (string $effective, string $known, DateTimeImmutable $recorded) =>
            $repo->candidatesAt('synthetic-market-instrument', 1, 'synthetic-feed', 'v1', 'EUR', 'spot',
                new DateTimeImmutable($effective), new DateTimeImmutable($known), $recorded);
        self::assertSame([], $query('2020-01-02', '2020-01-07', new DateTimeImmutable('+1 minute')));
        self::assertSame([], $query('2020-01-07', '2020-01-04', new DateTimeImmutable('+1 minute')));
        self::assertSame([], $query('2020-01-07', '2020-01-07', new DateTimeImmutable('2020-01-07')));
        self::assertSame([$first], array_map(fn ($item) => $item->captureId,
            $query('2020-01-07', '2020-01-05', new DateTimeImmutable('+1 minute'))));
        self::assertSame([$second, $first], array_map(fn ($item) => $item->captureId,
            $query('2020-01-07', '2020-01-07', new DateTimeImmutable('+1 minute'))));
        try {
            $repo->record($first, $manifest, $this->quote('2.00'));
            self::fail('Conflicting quote replay accepted.');
        } catch (InvalidArgumentException) {
            $this->assertDatabaseCount('market_quote_candidates', 2);
        }
    }

    public function test_scope_and_database_immutability(): void
    {
        $manifest = $this->setupCatalog();
        $repo = new MarketQuoteCandidateRepository();
        try {
            $repo->record((string) Str::uuid(), $manifest, $this->quote(currency: 'USD'));
            self::fail('Wrong currency accepted.');
        } catch (InvalidArgumentException) {
            $this->assertDatabaseCount('market_quote_candidates', 0);
        }
        $repo->record((string) Str::uuid(), $manifest, $this->quote());
        foreach ([
            fn () => DB::table('market_quote_candidates')->update(['price' => '5']),
            fn () => DB::table('market_quote_candidates')->delete(),
            fn () => DB::statement('TRUNCATE market_quote_candidates CASCADE'),
        ] as $operation) {
            try {
                DB::transaction($operation);
                self::fail('Quote history mutated.');
            } catch (QueryException $error) {
                self::assertSame('23514', $error->errorInfo[0]);
            }
        }
        $this->assertDatabaseCount('market_quote_candidates', 1);
    }
}
