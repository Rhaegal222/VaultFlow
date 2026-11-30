<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\FinancialPlanning\MarketData\FxRateCandidate;
use App\Services\FinancialPlanning\MarketData\FxRateCandidateRepository;
use App\Services\FinancialPlanning\MarketData\FxRateRequest;
use App\Services\FinancialPlanning\MarketData\MarketDataCapability;
use App\Services\FinancialPlanning\MarketData\MarketDataProviderDefinition;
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

final class FxRateCandidateRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private function manifest(): ProviderTransportManifest
    {
        $manifest = new ProviderTransportManifest(new MarketDataProviderDefinition('synthetic-fx','v1',[
            MarketDataCapability::fx('EUR','USD','historical'),
            MarketDataCapability::fx('USD','EUR','historical'),
        ], 500, 5), ['rate'=>new ProviderHttpEndpoint('market.example.test','/rates')],1024);
        (new PostgresProviderTransportStore())->bind($manifest);
        return $manifest;
    }

    private function request(?string $date = '2020-02-03', string $base = 'EUR', string $quote = 'USD',
        string $known = '2020-02-05T00:00:00Z'): FxRateRequest
    {
        return new FxRateRequest($base,$quote,'historical',new DateTimeImmutable('2020-02-04T00:00:00Z'),
            new DateTimeImmutable($known),$date);
    }

    private function rate(?string $date = '2020-02-03', string $value = '1.234567890123456789',
        string $known = '2020-02-04T00:00:00Z'): FxRateCandidate
    {
        $at = new DateTimeImmutable($known);
        return new FxRateCandidate('synthetic-fx','v1','EUR','USD',$value,
            $date === null ? new DateTimeImmutable('2020-02-03T10:00:00Z') : null,null,null,$at,$at,$date,
            hash('sha256','synthetic response'));
    }

    public function test_exact_replay_direction_granularity_and_three_cutoffs(): void
    {
        $manifest = $this->manifest();
        $repo = new FxRateCandidateRepository();
        $civil = (string) Str::uuid();
        $instant = (string) Str::uuid();
        $request = $this->request();
        self::assertTrue($repo->record($civil,$manifest,$request,$this->rate()));
        self::assertFalse($repo->record($civil,$manifest,$request,$this->rate(known:'2020-02-04T01:00:00+01:00')));
        self::assertTrue($repo->record($instant,$manifest,$this->request(null),$this->rate(null)));
        $stored = $repo->read($civil);
        self::assertSame('1.234567890123456789',$stored?->rate->rate);
        self::assertSame('2020-02-03',$stored?->rate->referenceOn);
        self::assertNull($stored?->rate->effectiveAt);
        self::assertSame(hash('sha256','synthetic response'),$stored?->rate->responseDigest);
        self::assertSame($manifest->fingerprint(),$stored?->manifestFingerprint);
        $after = new DateTimeImmutable('+1 minute');
        foreach ([
            [$request,[$civil]],
            [$this->request(null),[$instant]],
            [$this->request('2020-02-02'),[]],
            [$this->request(base:'USD',quote:'EUR'),[]],
            [$this->request(known:'2020-02-03T00:00:00Z'),[]],
        ] as [$query,$ids]) {
            self::assertSame($ids,array_map(fn($row)=>$row->captureId,$repo->candidatesAt('synthetic-fx','v1',$query,$after)));
        }
        self::assertSame([],$repo->candidatesAt('synthetic-fx','v1',$request,new DateTimeImmutable('2020-02-05T00:00:00Z')));
        try {
            $repo->record($civil,$manifest,$request,$this->rate(value:'1.2'));
            self::fail('Conflicting FX replay accepted.');
        } catch (InvalidArgumentException) {
            $this->assertDatabaseCount('market_fx_candidates',2);
        }
        try {
            $repo->record((string)Str::uuid(),$manifest,$this->request(base:'USD',quote:'EUR'),$this->rate());
            self::fail('Inverse direction accepted.');
        } catch (InvalidArgumentException) {
            $this->assertDatabaseCount('market_fx_candidates',2);
        }
    }

    public function test_raw_database_guards_and_immutability(): void
    {
        $manifest = $this->manifest();
        (new FxRateCandidateRepository())->record((string) Str::uuid(),$manifest,$this->request(),$this->rate());
        $row = (array) DB::table('market_fx_candidates')->first();
        foreach ([
            ['effective_at'=>'2020-02-03T00:00:00Z'],
            ['quote_currency'=>'EUR'],
            ['rate'=>'0'],
            ['response_digest'=>'invalid'],
            ['known_at'=>'2099-01-01T00:00:00Z'],
        ] as $invalid) {
            $this->rejectSql(fn()=>DB::table('market_fx_candidates')->insert(array_replace($row,['capture_id'=>(string)Str::uuid()],$invalid)));
        }
        foreach ([
            fn()=>DB::table('market_fx_candidates')->update(['rate'=>'2']),
            fn()=>DB::table('market_fx_candidates')->delete(),
            fn()=>DB::statement('TRUNCATE market_fx_candidates CASCADE'),
        ] as $operation) {
            $this->rejectSql($operation);
        }
        $this->assertDatabaseCount('market_fx_candidates',1);
    }

    public function test_selection_conflicts_and_withdrawals_never_fallback(): void
    {
        $manifest = $this->manifest();
        $repo = new FxRateCandidateRepository();
        $request = $this->request();
        $after = new DateTimeImmutable('+1 minute');
        $select = fn ($query = null, $age = 1, $recorded = null) =>
            $repo->selectAt('synthetic-fx','v1',$query ?? $request,$recorded ?? $after,$age);
        self::assertSame('missing',$select()->status);
        $first = (string) Str::uuid();
        $second = (string) Str::uuid();
        $conflict = (string) Str::uuid();
        $repo->record($first,$manifest,$request,$this->rate(value:'1.2'));
        $repo->record($second,$manifest,$request,$this->rate(value:'1.20'));
        self::assertSame('fresh',$select()->status);
        self::assertSame('days',$select()->ageUnit);
        self::assertSame(1,$select()->age);
        self::assertSame('stale',$select(age:0)->status);
        $repo->record($conflict,$manifest,$request,$this->rate(value:'1.3'));
        self::assertSame('ambiguous',$select()->status);
        self::assertNull($select()->candidate);
        $before = new DateTimeImmutable(DB::selectOne('SELECT clock_timestamp() AS ts')->ts);
        $known = new DateTimeImmutable('2020-02-04T12:00:00Z');
        self::assertTrue($repo->invalidate($conflict,'source_correction',$known));
        self::assertFalse($repo->invalidate($conflict,'source_correction',$known));
        self::assertSame('ambiguous',$select(recorded:$before)->status);
        self::assertSame('ambiguous',$select($this->request(known:'2020-02-04T01:00:00Z'))->status);
        self::assertSame('fresh',$select()->status);
        $repo->invalidate($first,'withdrawn',$known);
        $repo->invalidate($second,'withdrawn',$known);
        self::assertSame('invalidated',$select()->status);
        self::assertNull($select()->candidate);
        self::assertSame('missing',$select($this->request('2020-02-02'))->status);
        self::assertSame('missing',$select($this->request(base:'USD',quote:'EUR'))->status);
        foreach ([
            fn()=>DB::table('market_fx_invalidations')->update(['reason'=>'integrity']),
            fn()=>DB::table('market_fx_invalidations')->delete(),
            fn()=>DB::statement('TRUNCATE market_fx_invalidations'),
        ] as $operation) {
            $this->rejectSql($operation);
        }
        $this->assertDatabaseCount('market_fx_candidates',3);
        $this->assertDatabaseCount('market_fx_invalidations',3);
    }

    public function test_instant_latest_withdrawal_does_not_substitute_older_rate(): void
    {
        $manifest = $this->manifest();
        $repo = new FxRateCandidateRepository();
        $request = $this->request(null);
        $older = new FxRateCandidate('synthetic-fx','v1','EUR','USD','1.1',
            new DateTimeImmutable('2020-02-02T10:00:00Z'),null,null,
            new DateTimeImmutable('2020-02-04T00:00:00Z'),new DateTimeImmutable('2020-02-04T00:00:00Z'));
        $repo->record((string)Str::uuid(),$manifest,$request,$older);
        $id = (string)Str::uuid();
        $repo->record($id,$manifest,$request,$this->rate(null));
        $after = new DateTimeImmutable('+1 minute');
        self::assertSame($id,$repo->selectAt('synthetic-fx','v1',$request,$after,50400)->candidate?->captureId);
        self::assertSame('fresh',$repo->selectAt('synthetic-fx','v1',$request,$after,50400)->status);
        self::assertSame('stale',$repo->selectAt('synthetic-fx','v1',$request,$after,50399)->status);
        $repo->invalidate($id,'withdrawn',new DateTimeImmutable('2020-02-04T12:00:00Z'));
        self::assertSame('invalidated',$repo->selectAt('synthetic-fx','v1',$request,$after,315360000)->status);
    }


    public function test_comparison_adapter_preserves_exact_capture_and_quality(): void
    {
        $manifest = $this->manifest();
        $repo = new FxRateCandidateRepository();
        $adapter = new \App\Services\FinancialPlanning\MarketData\PublicFxComparisonAdapter($repo);
        $id = (string) Str::uuid();
        $other = (string) Str::uuid();
        $after = new DateTimeImmutable('+1 minute');
        $select = fn ($capture = null, $age = 1, $recorded = null, $base = 'EUR', $quote = 'USD') =>
            $adapter->selection('synthetic-fx', 'v1', $base, $quote, '2020-02-03', '2020-02-04',
                new DateTimeImmutable('2020-02-05T00:00:00Z'), $recorded ?? $after, $age, $capture ?? $id);
        self::assertSame(['status'=>'missing','candidate'=>null], $select());
        $repo->record($id, $manifest, $this->request(), $this->rate());
        $fresh = $select();
        self::assertSame('fresh', $fresh['status']);
        self::assertSame($id, $fresh['candidate']['capture_id']);
        self::assertSame('1.234567890123456789', $fresh['candidate']['rate']);
        self::assertSame($manifest->fingerprint(), $fresh['candidate']['manifest_fingerprint']);
        self::assertSame(hash('sha256','synthetic response'), $fresh['candidate']['response_digest']);
        self::assertNull($fresh['candidate']['effective_at']);
        self::assertNull($fresh['candidate']['published_at']);
        self::assertSame('stale', $select(age:0)['status']);
        self::assertSame(['status'=>'unavailable','candidate'=>null], $select($other));
        self::assertSame('missing', $select(recorded:new DateTimeImmutable('2020-02-05T00:00:00Z'))['status']);
        self::assertSame('missing', $select(base:'USD',quote:'EUR')['status']);
        $repo->record($other, $manifest, $this->request(), $this->rate(value:'1.3'));
        self::assertSame(['status'=>'ambiguous','candidate'=>null], $select());
        $known = new DateTimeImmutable('2020-02-04T12:00:00Z');
        $repo->invalidate($other, 'withdrawn', $known);
        self::assertSame('fresh', $select()['status']);
        $repo->invalidate($id, 'withdrawn', $known);
        self::assertSame(['status'=>'invalidated','candidate'=>null], $select());
    }


    public function test_comparison_adapter_refuses_equal_valued_alternate_capture(): void
    {
        $manifest = $this->manifest();
        $repo = new FxRateCandidateRepository();
        $adapter = new \App\Services\FinancialPlanning\MarketData\PublicFxComparisonAdapter($repo);
        $first = (string) Str::uuid();
        $second = (string) Str::uuid();
        $repo->record($first, $manifest, $this->request(), $this->rate(value:'1.2'));
        $repo->record($second, $manifest, $this->request(), $this->rate(value:'1.20', known:'2020-02-04T01:00:00Z'));
        $select = fn (string $id) => $adapter->selection('synthetic-fx','v1','EUR','USD',
            '2020-02-03','2020-02-04',new DateTimeImmutable('2020-02-05T00:00:00Z'),
            new DateTimeImmutable('+1 minute'),1,$id);
        self::assertSame(['status'=>'unavailable','candidate'=>null], $select($first));
        self::assertSame($second, $select($second)['candidate']['capture_id']);
    }

    public function test_comparison_adapter_enforces_independent_knowledge_and_recorded_cutoffs(): void
    {
        $manifest = $this->manifest();
        $repo = new FxRateCandidateRepository();
        $adapter = new \App\Services\FinancialPlanning\MarketData\PublicFxComparisonAdapter($repo);
        $id = (string) Str::uuid();
        $repo->record($id, $manifest, $this->request(), $this->rate());
        $known = new DateTimeImmutable('2020-02-04T00:00:00Z');
        $recorded = $repo->read($id)->recordedAt;
        $select = fn (DateTimeImmutable $k, DateTimeImmutable $r) => $adapter->selection(
            'synthetic-fx','v1','EUR','USD','2020-02-03','2020-02-04',$k,$r,1,$id);
        self::assertSame('fresh', $select($known,$recorded)['status']);
        self::assertSame(['status'=>'missing','candidate'=>null], $select($known->modify('-1 microsecond'),$recorded));
        self::assertSame(['status'=>'missing','candidate'=>null], $select($known,$recorded->modify('-1 microsecond')));
        $repo->invalidate($id,'withdrawn',new DateTimeImmutable('2020-02-04T12:00:00Z'));
        $withdrawnRecorded = new DateTimeImmutable('+1 minute');
        self::assertSame('fresh', $select($known,$withdrawnRecorded)['status']);
        self::assertSame('fresh', $select(new DateTimeImmutable('2020-02-05T00:00:00Z'),$recorded)['status']);
        self::assertSame(['status'=>'invalidated','candidate'=>null],
            $select(new DateTimeImmutable('2020-02-05T00:00:00Z'),$withdrawnRecorded));
    }

    private function rejectSql(callable $operation): void
    {
        try {
            DB::transaction($operation);
            self::fail('Invalid FX history mutation accepted.');
        } catch (QueryException $error) {
            self::assertSame('23514',$error->errorInfo[0]);
        }
    }
}
