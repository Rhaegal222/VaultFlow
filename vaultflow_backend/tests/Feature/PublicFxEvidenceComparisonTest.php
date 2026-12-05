<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Reconciliation\FxEvidenceRegistry;
use App\Services\Reconciliation\PublicFxEvidenceComparison;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class PublicFxEvidenceComparisonTest extends TestCase
{
    use RefreshDatabase;

    public function test_exact_declared_comparison_preserves_late_recording_and_unknown_publication(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic currency asset', 'type' => 'LIQUIDITY']);
        $source = (string) Str::uuid();
        $capture = (string) Str::uuid();
        $fx = new FxEvidenceRegistry();
        $this->travelTo(new DateTimeImmutable('2054-03-08T10:00:00Z'));
        $receipt = $fx->record($owner, $source, 'CAD', 'JPY', '2054-03-01', '1.234567890123456789', 0, 'Synthetic declared FX');
        $foreign = $fx->record($other, $source, 'CAD', 'JPY', '2054-03-01', '1.234567890123456789', 0, 'Synthetic other owner');
        $candidate = ['capture_id' => $capture, 'provider_id' => 'synthetic-fx', 'provider_version' => 'v1',
            'manifest_fingerprint' => hash('sha256', 'synthetic manifest'), 'response_digest' => hash('sha256', 'synthetic response'),
            'base_currency' => 'CAD', 'quote_currency' => 'JPY', 'rate' => '1.234567890123456789',
            'reference_on' => '2054-03-01', 'delivery' => 'historical', 'effective_at' => null,
            'provider_at' => null, 'published_at' => null, 'acquired_at' => '2054-03-07T10:00:00Z',
            'known_at' => '2054-03-07T11:00:00Z', 'recorded_at' => '2054-03-08T09:00:00Z'];
        $compare = new PublicFxEvidenceComparison();
        $inspect = fn (array $selection, ?string $revision = null, string $recorded = '2054-03-08T12:00:00Z',
            string $known = '2054-03-08T12:00:00Z', int $age = 2) => $compare->inspect(
                $owner, $asset->id, 'CAD', 'JPY', '2054-03-01', '2054-03-02', new DateTimeImmutable($known),
                new DateTimeImmutable($recorded), $age, $revision ?? $receipt['revision_id'], $capture, $selection);
        $selection = ['status' => 'fresh', 'candidate' => $candidate];
        $result = $inspect($selection);
        $this->assertSame('equal_declared_rate', $result['comparison']);
        $this->assertSame('held', $result['status']);
        $this->assertSame('explicit_binding_contract_required', $result['blocker']);
        $this->assertNull($result['public_reference']['published_at']);
        $this->assertNull($result['public_reference']['effective_at']);
        $this->assertSame('1.234567890123456789', $result['public_reference']['rate']);
        foreach (['qualified', 'binding_authority', 'posting_authority', 'provenance_verified', 'entitlement_verified', 'statutory_authority', 'execution_authority'] as $flag) {
            $this->assertFalse($result[$flag]);
        }
        $this->assertSame('public_reference_outside_cutoff', $inspect($selection, recorded: '2054-03-07T23:00:00Z')['blocker']);
        $this->assertSame('public_reference_outside_cutoff', $inspect($selection, known: '2054-03-07T10:30:00Z')['blocker']);
        $this->assertSame('public_reference_stale', $inspect($selection, age: 0)['blocker']);
        $this->assertSame('owned_revision_unavailable', $inspect($selection, $foreign['revision_id'])['blocker']);
        foreach (['missing', 'ambiguous', 'invalidated', 'unavailable'] as $status) {
            $this->assertSame('public_reference_'.$status, $inspect(['status' => $status])['blocker']);
        }
        $this->assertSame('rate_conflict', $inspect(['status' => 'fresh', 'candidate' => array_replace($candidate, ['rate' => '1.234567890123456788'])])['blocker']);
        foreach ([['base_currency' => 'JPY', 'quote_currency' => 'CAD'], ['effective_at' => '2054-03-01T00:00:00Z'],
            ['capture_id' => (string) Str::uuid()], ['rate' => '0'], ['published_at' => '2054-03-08T12:00:00Z']] as $invalid) {
            try {
                $inspect(['status' => 'fresh', 'candidate' => array_replace($candidate, $invalid)]);
                $this->fail('Invalid public comparison accepted.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->travelTo(new DateTimeImmutable('2054-03-09T10:00:00Z'));
        $fx->record($owner, $source, 'CAD', 'JPY', '2054-03-01', null, 1, 'Synthetic withdrawal', true);
        $this->assertSame($result, $inspect($selection));
        $this->assertSame('owned_revision_unavailable', $inspect($selection, known: '2054-03-09T12:00:00Z')['blocker']);
        $this->assertDatabaseCount('fx_evidence_revisions', 3);
        $this->assertDatabaseCount('valuation_evidence_receipts', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    public function test_repository_adapter_compares_owned_revision_without_authority(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $asset = Asset::create(['user_id'=>$owner->id, 'name'=>'Synthetic asset', 'type'=>'LIQUIDITY']);
        $manifest = new \App\Services\FinancialPlanning\MarketData\ProviderTransportManifest(
            new \App\Services\FinancialPlanning\MarketData\MarketDataProviderDefinition('synthetic-fx','v1',[
                \App\Services\FinancialPlanning\MarketData\MarketDataCapability::fx('CAD','JPY','historical')
            ],500,5), ['rate'=>new \App\Services\FinancialPlanning\MarketData\ProviderHttpEndpoint('market.example.test','/rates')],1024);
        (new \App\Services\FinancialPlanning\MarketData\PostgresProviderTransportStore())->bind($manifest);
        $repo = new \App\Services\FinancialPlanning\MarketData\FxRateCandidateRepository();
        $adapter = new \App\Services\FinancialPlanning\MarketData\PublicFxComparisonAdapter($repo);
        $capture = (string) Str::uuid();
        $at = new DateTimeImmutable('2020-06-02T10:00:00Z');
        $request = new \App\Services\FinancialPlanning\MarketData\FxRateRequest('CAD','JPY','historical',
            $at,$at,'2020-06-01');
        $repo->record($capture,$manifest,$request,new \App\Services\FinancialPlanning\MarketData\FxRateCandidate(
            'synthetic-fx','v1','CAD','JPY','1.25',null,null,null,$at,$at,'2020-06-01'));
        $registry = new FxEvidenceRegistry();
        $owned = $registry->record($owner,(string) Str::uuid(),'CAD','JPY','2020-06-01','1.25',0,'Synthetic declaration');
        $after = new DateTimeImmutable('+1 minute');
        $inspect = fn (User $actor, ?string $revision = null) => $adapter->inspect($actor,$asset->id,'synthetic-fx','v1','CAD','JPY',
            '2020-06-01','2020-06-02',$after,$after,1,$revision ?? $owned['revision_id'],$capture);
        $result = $inspect($owner);
        self::assertSame('equal_declared_rate',$result['comparison']);
        self::assertSame('held',$result['status']);
        self::assertSame('explicit_binding_contract_required',$result['blocker']);
        foreach (['qualified','binding_authority','posting_authority','provenance_verified','entitlement_verified',
            'statutory_authority','execution_authority'] as $flag) {
            self::assertFalse($result[$flag]);
        }
        try {
            $inspect($other);
            self::fail('Foreign asset accepted.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $error) {
            self::assertSame(404,$error->getStatusCode());
        }
        $foreign = $registry->record($other,(string) Str::uuid(),'CAD','JPY','2020-06-01','1.25',0,'Synthetic foreign declaration');
        $denied = $inspect($owner,$foreign['revision_id']);
        self::assertSame('owned_revision_unavailable',$denied['blocker']);
        self::assertNull($denied['owned_revision']);
        self::assertNull($denied['comparison']);
        self::assertFalse($denied['qualified']);
        self::assertFalse($denied['posting_authority']);
        $this->assertDatabaseCount('fx_evidence_revisions',2);
        $this->assertDatabaseCount('valuation_evidence_receipts',0);
        $this->assertDatabaseCount('public_fx_comparison_receipts',0);
        $this->assertDatabaseCount('transactions',0);
        $command = (string) Str::uuid();
        $this->travelTo($after->modify('+1 minute'));
        $record = fn (string $key, DateTimeImmutable $cutoff, string $version = 'v1') => $adapter->record(
            $owner,$key,$asset->id,'synthetic-fx',$version,'CAD','JPY','2020-06-01','2020-06-02',
            $cutoff,$cutoff,1,$owned['revision_id'],$capture);
        $first = $record($command,$after);
        self::assertFalse($first['replayed']);
        self::assertSame($result,$first['result']);
        self::assertSame('synthetic-fx',$first['request']['provider_id']);
        self::assertSame('v1',$first['request']['provider_version']);
        $repo->invalidate($capture,'withdrawn',new DateTimeImmutable('2020-06-03T00:00:00Z'));
        $db = \Illuminate\Support\Facades\DB::connection();
        $db->enableQueryLog();
        $db->flushQueryLog();
        try {
            $replay = $record($command,$after);
            self::assertSame(array_replace($first,['replayed'=>true]),$replay);
            foreach ($db->getQueryLog() as $query) {
                self::assertStringNotContainsString('market_fx_candidates',strtolower($query['query']));
                self::assertStringNotContainsString('market_fx_invalidations',strtolower($query['query']));
            }
        } finally {
            $db->disableQueryLog();
            $db->flushQueryLog();
        }
        try {
            $record($command,$after,'v2');
            self::fail('Conflicting provider version replay accepted.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('public_fx_comparison_receipts',1);
        }
        $this->travelBack();
        $this->assertDatabaseCount('valuation_evidence_receipts',0);
        $this->assertDatabaseCount('transactions',0);

    }
}
