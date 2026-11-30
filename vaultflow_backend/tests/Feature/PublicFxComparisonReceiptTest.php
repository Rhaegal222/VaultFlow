<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Reconciliation\FxEvidenceRegistry;
use App\Services\Reconciliation\PublicFxComparisonReceipt;
use DateTimeImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

final class PublicFxComparisonReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_table_rebuild_retains_guard_when_function_survives(): void
    {
        $this->assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        $this->assertDatabaseCount('public_fx_comparison_receipts', 0);
        // Reproduce the PostgreSQL schema rebuild case: dropping a table also
        // drops its triggers, but not the standalone trigger function.
        DB::statement('DROP TABLE public_fx_comparison_receipts');
        $this->assertNotNull(DB::selectOne("SELECT to_regprocedure('p2_guard_public_fx_receipt()') AS guard")->guard);
        $migration = require database_path('migrations/2026_11_30_233000_create_public_fx_comparison_receipts.php');
        $migration->up();
        $triggers = DB::table('pg_trigger')->whereRaw("tgrelid = 'public_fx_comparison_receipts'::regclass")
            ->whereIn('tgname', ['p2_public_fx_receipt_guard', 'p2_public_fx_receipt_truncate_guard'])
            ->orderBy('tgname')->pluck('tgname')->all();
        $this->assertSame(['p2_public_fx_receipt_guard', 'p2_public_fx_receipt_truncate_guard'], $triggers);
        try {
            DB::transaction(fn () => DB::statement('TRUNCATE public_fx_comparison_receipts'));
            $this->fail('Rebuilt receipt truncate guard missing.');
        } catch (QueryException $e) {
            $this->assertSame('23514', $e->errorInfo[0]);
        }
        $this->assertDatabaseCount('public_fx_comparison_receipts', 0);
    }

    public function test_original_comparison_is_immutable_and_replay_does_not_reselect(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic receipt asset', 'type' => 'LIQUIDITY']);
        $source = (string) Str::uuid();
        $capture = (string) Str::uuid();
        $command = (string) Str::uuid();
        $this->travelTo(new DateTimeImmutable('2056-04-04T12:00:00Z'));
        $fx = new FxEvidenceRegistry();
        $rate = $fx->record($owner, $source, 'CHF', 'CAD', '2056-04-01', '1.234567890123456789', 0, 'Synthetic rate');
        $selection = ['status' => 'fresh', 'candidate' => [
            'capture_id' => $capture, 'provider_id' => 'synthetic-fx', 'provider_version' => 'v1',
            'manifest_fingerprint' => hash('sha256', 'synthetic manifest'), 'response_digest' => null,
            'base_currency' => 'CHF', 'quote_currency' => 'CAD', 'rate' => '1.234567890123456789',
            'reference_on' => '2056-04-01', 'delivery' => 'historical', 'effective_at' => null,
            'provider_at' => null, 'published_at' => null, 'acquired_at' => '2056-04-02T10:00:00Z',
            'known_at' => '2056-04-02T11:00:00Z', 'recorded_at' => '2056-04-03T10:00:00Z']];
        $service = new PublicFxComparisonReceipt();
        $record = fn (string $key, array $envelope, string $known = '2056-04-04T12:00:00Z') => $service->record(
            $owner, $key, $asset->id, 'CHF', 'CAD', '2056-04-01', '2056-04-02',
            new DateTimeImmutable($known), new DateTimeImmutable('2056-04-04T12:00:00Z'),
            2, $rate['revision_id'], $capture, $envelope);
        $first = $record($command, $selection);
        $this->assertFalse($first['replayed']);
        $this->assertSame('equal_declared_rate', $first['result']['comparison']);
        $this->assertFalse($first['binding_authority']);
        $this->assertFalse($first['result']['provenance_verified']);
        $this->assertNull($first['current_validity']);
        $original = $service->read($owner, $first['id']);
        $this->assertArrayNotHasKey('selection', $original['request']);
        $this->assertSame($original + ['replayed' => true], $record($command,
            ['candidate' => array_reverse($selection['candidate'], true), 'status' => 'fresh'], '2056-04-04T13:00:00+01:00'));
        $this->travelTo(new DateTimeImmutable('2056-04-05T12:00:00Z'));
        $fx->record($owner, $source, 'CHF', 'CAD', '2056-04-01', null, 1, 'Synthetic withdrawal', true);
        $this->assertSame($original, $service->read($owner, $first['id']));
        $this->assertSame($original + ['replayed' => true], $record($command, $selection));
        $held = $record((string) Str::uuid(), ['status' => 'invalidated'], '2056-04-05T12:00:00Z');
        $this->assertSame('public_reference_invalidated', $held['result']['blocker']);
        $this->assertFalse($held['posting_authority']);
        try {
            $record($command, ['status' => 'invalidated']);
            $this->fail('Conflicting receipt replay accepted.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('public_fx_comparison_receipts', 2);
        }
        try {
            $service->read($other, $first['id']);
            $this->fail('Foreign receipt accepted.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
        foreach ([
            fn () => DB::table('public_fx_comparison_receipts')->where('id', $first['id'])->update(['encrypted_evidence' => 'Synthetic rewrite']),
            fn () => DB::table('public_fx_comparison_receipts')->where('id', $first['id'])->delete(),
            fn () => DB::statement('TRUNCATE public_fx_comparison_receipts'),
        ] as $write) {
            try {
                DB::transaction($write);
                $this->fail('Immutable receipt mutation accepted.');
            } catch (QueryException $e) {
                $this->assertSame('23514', $e->errorInfo[0]);
            }
        }
        $row = (array) DB::table('public_fx_comparison_receipts')->where('id', $first['id'])->first();
        $forged = (string) Str::uuid();
        DB::table('public_fx_comparison_receipts')->insert(array_replace($row, ['id' => $forged, 'command_id' => (string) Str::uuid()]));
        try {
            $service->read($owner, $forged);
            $this->fail('Copied ciphertext accepted as new identity.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('public_fx_comparison_receipts', 3);
        }
        $this->assertDatabaseCount('fx_evidence_revisions', 2);
        $this->assertDatabaseCount('valuation_evidence_receipts', 0);
        $this->assertDatabaseCount('transactions', 0);
        $owner->delete();
        $this->assertDatabaseCount('public_fx_comparison_receipts', 0);
        $this->travelBack();
    }

    public function test_lazy_selection_replays_missing_and_fresh_without_reselection(): void
    {
        $owner = User::factory()->create();
        $foreign = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic lazy FX', 'type' => 'LIQUIDITY']);
        $this->travelTo(new DateTimeImmutable('2058-06-05T12:00:00Z'));
        $registry = new FxEvidenceRegistry();
        $source = (string) Str::uuid();
        $rate = $registry->record($owner, $source, 'CHF', 'CAD', '2058-06-01', '1.25', 0, 'Synthetic rate');
        $capture = (string) Str::uuid();
        $service = new PublicFxComparisonReceipt();
        $cutoff = new DateTimeImmutable('2058-06-05T12:00:00Z');
        $record = fn ($key, $select, $provider = 'synthetic-fx', $version = 'v1', $actor = null) =>
            $service->recordFromSelection($actor ?? $owner, $key, $asset->id, 'CHF', 'CAD',
                '2058-06-01', '2058-06-02', $cutoff, $cutoff, 2, $rate['revision_id'], $capture,
                $provider, $version, $select);
        $calls = 0;
        $missingKey = (string) Str::uuid();
        $missing = $record($missingKey, function () use (&$calls) {
            $calls++;
            return ['status' => 'missing'];
        });
        $this->assertSame(1, $calls);
        $this->assertSame('public_reference_missing', $missing['result']['blocker']);
        $this->assertSame('synthetic-fx', $missing['request']['provider_id']);
        $never = fn () => $this->fail('Selector invoked on replay or rejected scope.');
        $this->assertSame($service->read($owner, $missing['id']) + ['replayed' => true], $record($missingKey, $never));
        foreach ([['other-fx', 'v1'], ['synthetic-fx', 'v2']] as [$provider, $version]) {
            try {
                $record($missingKey, $never, $provider, $version);
                $this->fail('Conflicting provider scope accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('public_fx_comparison_receipts', 1);
            }
        }
        try {
            $record($missingKey, $never, 'synthetic-fx', 'v1', $foreign);
            $this->fail('Foreign asset accepted.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
        $candidate = ['capture_id' => $capture, 'provider_id' => 'synthetic-fx', 'provider_version' => 'v1',
            'manifest_fingerprint' => hash('sha256', 'synthetic manifest'), 'response_digest' => null,
            'base_currency' => 'CHF', 'quote_currency' => 'CAD', 'rate' => '1.25',
            'reference_on' => '2058-06-01', 'delivery' => 'historical', 'effective_at' => null,
            'provider_at' => null, 'published_at' => null, 'acquired_at' => '2058-06-02T10:00:00Z',
            'known_at' => '2058-06-02T11:00:00Z', 'recorded_at' => '2058-06-03T10:00:00Z'];
        $freshKey = (string) Str::uuid();
        $fresh = $record($freshKey, function () use (&$calls, $candidate) {
            $calls++;
            return ['status' => 'fresh', 'candidate' => $candidate];
        });
        $this->assertSame(2, $calls);
        $this->assertSame('equal_declared_rate', $fresh['result']['comparison']);
        $this->travelTo(new DateTimeImmutable('2058-06-06T12:00:00Z'));
        $registry->record($owner, $source, 'CHF', 'CAD', '2058-06-01', null, 1, 'Synthetic withdrawal', true);
        $this->assertSame($service->read($owner, $fresh['id']) + ['replayed' => true], $record($freshKey, $never));
        $this->assertSame(2, $calls);
        $this->assertNull($fresh['current_validity']);
        $this->assertFalse($fresh['binding_authority']);
        try {
            $record((string) Str::uuid(), fn () => ['status' => 'fresh',
                'candidate' => array_replace($candidate, ['provider_version' => 'v2'])]);
            $this->fail('Mismatched selected provider version accepted.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('public_fx_comparison_receipts', 2);
        }
        $this->assertDatabaseCount('valuation_evidence_receipts', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    public function test_receipt_formats_coexist_but_command_identity_cannot_switch_formats(): void
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic format compatibility', 'type' => 'LIQUIDITY']);
        $service = new PublicFxComparisonReceipt();
        $legacyKey = (string) Str::uuid();
        $lazyKey = (string) Str::uuid();
        $revision = (string) Str::uuid();
        $capture = (string) Str::uuid();
        $cutoff = new DateTimeImmutable('2020-07-02T12:00:00Z');
        $scope = fn ($key) => [$owner, $key, $asset->id, 'CHF', 'CAD', '2020-07-01',
            '2020-07-02', $cutoff, $cutoff, 1, $revision, $capture];
        $selection = ['status' => 'missing'];
        $legacy = fn ($key) => $service->record(...[...$scope($key), $selection]);
        $lazy = fn ($key, $select) => $service->recordFromSelection(...[...$scope($key), 'synthetic-fx', 'v1', $select]);
        $v1 = $legacy($legacyKey);
        $v2 = $lazy($lazyKey, fn () => $selection);
        $this->assertFalse($v1['replayed']);
        $this->assertFalse($v2['replayed']);
        $this->assertNotSame($v1['id'], $v2['id']);
        $this->assertSame($v1['result'], $v2['result']);
        $this->assertArrayNotHasKey('provider_id', $v1['request']);
        $this->assertSame('synthetic-fx', $v2['request']['provider_id']);
        $this->assertSame('v1', $v2['request']['provider_version']);
        $before = DB::table('public_fx_comparison_receipts')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
        foreach ([$v1['id'] => 1, $v2['id'] => 2] as $id => $version) {
            $encrypted = DB::table('public_fx_comparison_receipts')->where('id', $id)->value('encrypted_evidence');
            $payload = json_decode(\Illuminate\Support\Facades\Crypt::decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame($version, $payload['format_version']);
            $this->assertSame(['status' => 'missing', 'candidate' => null], $payload['request']['selection']);
        }
        $never = fn () => $this->fail('Selector invoked on incompatible command or replay.');
        foreach ([fn () => $lazy($legacyKey, $never), fn () => $legacy($lazyKey)] as $conflict) {
            try {
                $conflict();
                $this->fail('Command switched receipt formats.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('fx_receipt', $e->errors());
            }
        }
        $this->assertSame($service->read($owner, $v1['id']) + ['replayed' => true], $legacy($legacyKey));
        $this->assertSame($service->read($owner, $v2['id']) + ['replayed' => true], $lazy($lazyKey, $never));
        $this->assertSame($before, DB::table('public_fx_comparison_receipts')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all());
        $this->assertDatabaseCount('public_fx_comparison_receipts', 2);
        $this->assertDatabaseCount('valuation_evidence_receipts', 0);
        $this->assertDatabaseCount('transactions', 0);
    }
}
