<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\FinancialPlanning\MarketData\InstrumentCatalogRepository;
use App\Services\FinancialPlanning\MarketData\InstrumentVersion;
use App\Services\FinancialPlanning\MarketData\MarketDataCapability;
use App\Services\FinancialPlanning\MarketData\MarketDataFailure;
use App\Services\FinancialPlanning\MarketData\MarketDataProviderDefinition;
use App\Services\FinancialPlanning\MarketData\MarketQuoteCandidateRepository;
use App\Services\FinancialPlanning\MarketData\MarketQuoteQualityRepository;
use App\Services\FinancialPlanning\MarketData\MarketQuoteRequest;
use App\Services\FinancialPlanning\MarketData\MarketQuoteSelection;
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

final class MarketQuoteQualityRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private function date(string $value): DateTimeImmutable
    {
        return new DateTimeImmutable($value);
    }

    private function fixture(): array
    {
        $instrument = new InstrumentVersion('synthetic-quality', 1, 'equity', 'EUR', 'TEST-A', 'SYN',
            [], 'active', $this->date('2020-01-01T00:00:00Z'), $this->date('2020-01-01T00:00:00Z'), 'synthetic');
        (new InstrumentCatalogRepository())->record($instrument);
        $manifest = new ProviderTransportManifest(new MarketDataProviderDefinition('synthetic-feed', 'v1',
            [MarketDataCapability::quote('equity', 'TEST-A', 'EUR', 'spot', 'historical')], 400, 2),
            ['quote' => new ProviderHttpEndpoint('market.example.test', '/quote')], 128);
        (new PostgresProviderTransportStore())->bind($manifest);

        return [$manifest, new MarketQuoteRequest($instrument, 'spot', 'historical',
            $this->date('2020-02-01T00:00:00Z'), $this->date('2020-02-01T00:00:00Z'))];
    }

    private function capture(ProviderTransportManifest $manifest, string $price, string $effective, string $known): string
    {
        $id = (string) Str::uuid();
        $instant = $this->date($known);
        (new MarketQuoteCandidateRepository())->record($id, $manifest,
            new PointInTimeQuote('synthetic-quality', 1, 'synthetic-feed', 'v1', 'EUR', $price,
                $this->date($effective), null, null, $instant, $instant, 'spot'));

        return $id;
    }

    private function select(string $effective = '2020-01-10T00:00:00Z', string $known = '2020-02-01T00:00:00Z',
        int $maxAge = 86400, ?DateTimeImmutable $recorded = null, string $provider = 'synthetic-feed'): MarketQuoteSelection
    {
        return (new MarketQuoteCandidateRepository())->selectAt('synthetic-quality', 1, $provider, 'v1', 'EUR', 'spot',
            $this->date($effective), $this->date($known), $recorded ?? $this->date('+1 minute'), $maxAge);
    }

    public function test_ambiguity_is_not_resolved_by_arrival_and_invalidation_respects_cutoffs(): void
    {
        [$manifest] = $this->fixture();
        self::assertSame('missing', $this->select()->status);
        $old = $this->capture($manifest, '2', '2020-01-08T00:00:00Z', '2020-01-08T01:00:00Z');
        $new = $this->capture($manifest, '3.00', '2020-01-09T00:00:00Z', '2020-01-09T01:00:00Z');
        self::assertSame('fresh', $this->select()->status);
        self::assertSame($new, $this->select()->candidate?->captureId);
        self::assertSame('stale', $this->select(maxAge: 86399)->status);
        $duplicate = $this->capture($manifest, '3.000', '2020-01-09T00:00:00Z', '2020-01-09T02:00:00Z');
        self::assertSame('fresh', $this->select()->status);
        $conflict = $this->capture($manifest, '4', '2020-01-09T00:00:00Z', '2020-01-09T03:00:00Z');
        self::assertSame('ambiguous', $this->select()->status);
        self::assertNull($this->select()->candidate);
        self::assertSame('fresh', $this->select(known: '2020-01-09T02:30:00Z')->status);
        $quality = new MarketQuoteQualityRepository();
        $before = $this->date(DB::selectOne('SELECT clock_timestamp() AS ts')->ts);
        $known = $this->date('2020-01-11T00:00:00Z');
        self::assertTrue($quality->invalidate($conflict, 'source_correction', $known));
        self::assertFalse($quality->invalidate($conflict, 'source_correction', $this->date('2020-01-11T01:00:00+01:00')));
        self::assertSame('ambiguous', $this->select(recorded: $before)->status);
        self::assertSame('ambiguous', $this->select(known: '2020-01-10T00:00:00Z')->status);
        self::assertSame('fresh', $this->select()->status);
        $quality->invalidate($new, 'withdrawn', $known);
        $quality->invalidate($duplicate, 'withdrawn', $known);
        $last = $this->select();
        self::assertSame('last_good_only', $last->status);
        self::assertSame('stale', $last->freshness);
        self::assertSame($old, $last->candidate?->captureId);
        self::assertTrue($last->newerInvalidated);
        $quality->invalidate($old, 'integrity', $known);
        self::assertSame('invalidated', $this->select()->status);
        self::assertNull($this->select()->candidate);
        self::assertSame('missing', $this->select(provider: 'other-provider')->status);
        self::assertDatabaseCount('market_quote_candidates', 4);
        self::assertDatabaseCount('market_quote_invalidations', 4);
    }

    public function test_failure_does_not_replace_price_and_recovery_preserves_history(): void
    {
        [$manifest, $request] = $this->fixture();
        $quality = new MarketQuoteQualityRepository();
        $event = (string) Str::uuid();
        $attempt = $this->date('2020-01-09T04:00:00Z');
        $known = $this->date('2020-01-09T05:00:00Z');
        $failure = new MarketDataFailure('rate_limited', 30);
        self::assertTrue($quality->recordFailure($event, $manifest, $request, $failure, $attempt, $known));
        self::assertFalse($quality->recordFailure($event, $manifest, $request, $failure,
            $this->date('2020-01-09T05:00:00+01:00'), $known));
        self::assertSame('unavailable', $this->select()->status);
        self::assertSame('rate_limited', $this->select()->failureReason);
        $old = $this->capture($manifest, '3', '2020-01-09T00:00:00Z', '2020-01-09T03:00:00Z');
        self::assertSame('last_good_only', $this->select()->status);
        self::assertSame($old, $this->select()->candidate?->captureId);
        self::assertSame('fresh', $this->select(known: '2020-01-09T03:30:00Z')->status);
        $new = $this->capture($manifest, '3.00', '2020-01-09T00:00:00Z', '2020-01-09T06:00:00Z');
        self::assertSame('fresh', $this->select()->status);
        self::assertSame($new, $this->select()->candidate?->captureId);
        self::assertSame('rate_limited', $this->select()->failureReason);
        try {
            $quality->recordFailure($event, $manifest, $request, new MarketDataFailure('timeout'), $attempt, $known);
            self::fail('Conflicting failure replay accepted.');
        } catch (InvalidArgumentException) {
            self::assertDatabaseCount('market_quote_failures', 1);
        }
        foreach ([
            fn () => DB::table('market_quote_failures')->update(['reason' => 'timeout']),
            fn () => DB::table('market_quote_failures')->delete(),
            fn () => DB::statement('TRUNCATE market_quote_failures'),
        ] as $operation) {
            $this->rejectSql($operation);
        }
    }

    public function test_invalidation_cannot_rewrite_or_predate_capture_knowledge(): void
    {
        [$manifest] = $this->fixture();
        $id = $this->capture($manifest, '3', '2020-01-09T00:00:00Z', '2020-01-09T03:00:00Z');
        $quality = new MarketQuoteQualityRepository();
        $this->rejectSql(fn () => $quality->invalidate($id, 'withdrawn', $this->date('2020-01-08T00:00:00Z')));
        $known = $this->date('2020-01-10T00:00:00Z');
        $quality->invalidate($id, 'withdrawn', $known);
        try {
            $quality->invalidate($id, 'integrity', $known);
            self::fail('Conflicting invalidation accepted.');
        } catch (InvalidArgumentException) {
            self::assertDatabaseCount('market_quote_invalidations', 1);
        }
        foreach ([
            fn () => DB::table('market_quote_invalidations')->update(['reason' => 'integrity']),
            fn () => DB::table('market_quote_invalidations')->delete(),
            fn () => DB::statement('TRUNCATE market_quote_invalidations'),
        ] as $operation) {
            $this->rejectSql($operation);
        }
    }

    private function rejectSql(callable $operation): void
    {
        try {
            DB::transaction($operation);
            self::fail('Immutable quality mutation accepted.');
        } catch (QueryException $error) {
            self::assertSame('23514', $error->errorInfo[0]);
        }
    }
}
