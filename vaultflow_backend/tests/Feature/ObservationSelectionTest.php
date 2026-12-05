<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Reconciliation\ObservationRegistry;
use App\Services\Reconciliation\ObservationSelection;
use App\Services\Reconciliation\ObservationSelectionPolicyRegistry;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ObservationSelectionTest extends TestCase
{
    use RefreshDatabase;

    private function asset(User $owner): Asset
    {
        return Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic selection asset', 'type' => 'LIQUIDITY']);
    }

    public function test_explicit_versioned_freshness_priority_and_currency_scope(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $registry = new ObservationRegistry();
        $policies = new ObservationSelectionPolicyRegistry();
        $selector = new ObservationSelection();
        $this->travelTo(new DateTimeImmutable('2047-03-01T10:00:00Z'));
        $old = $registry->record($owner, $asset->id, (string) Str::uuid(), 'cash_balance', 'manual', 'EUR', '2047-01-01', '37.50', 0, 'Synthetic manual');
        $fresh = $registry->record($owner, $asset->id, (string) Str::uuid(), 'cash_balance', 'estimate', 'EUR', '2047-02-28', '41.25', 0, 'Synthetic estimate');
        $registry->record($owner, $asset->id, (string) Str::uuid(), 'cash_balance', 'manual', 'USD', '2047-02-28', '99', 0, 'Synthetic USD');
        $p1 = $policies->record($owner, 'cash_balance', 5, 2, 7, false, 0, 'Synthetic rank first');
        $cutoff = new DateTimeImmutable('2047-03-02T00:00:00Z');
        $result = $selector->select($owner, $asset->id, 'cash_balance', 'EUR', '2047-03-01', $cutoff, $p1['id']);
        $this->assertSame($old['revision_id'], $result['selected']['revision_id']);
        $this->assertSame('stale', $result['selected']['freshness']);
        $this->assertFalse($result['qualified']);
        $this->assertCount(2, $result['candidates']);
        $this->travelTo(new DateTimeImmutable('2047-03-03T10:00:00Z'));
        $p2 = $policies->record($owner, 'cash_balance', 5, 2, 7, true, 1, 'Synthetic fresh first');
        $now = new DateTimeImmutable('2047-03-04T00:00:00Z');
        $this->assertSame($fresh['revision_id'], $selector->select($owner, $asset->id, 'cash_balance', 'EUR', '2047-03-01', $now, $p2['id'])['selected']['revision_id']);
        $this->assertSame($old['revision_id'], $selector->select($owner, $asset->id, 'cash_balance', 'EUR', '2047-03-01', $now, $p1['id'])['selected']['revision_id']);
        $this->expectException(ValidationException::class);
        $selector->select($owner, $asset->id, 'cash_balance', 'EUR', '2047-03-01', $cutoff, $p2['id']);
    }

    public function test_comparable_conflict_and_latest_unknown_are_not_silently_discarded(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $registry = new ObservationRegistry();
        $this->travelTo(new DateTimeImmutable('2047-04-01T10:00:00Z'));
        $p = (new ObservationSelectionPolicyRegistry())->record($owner, 'quantity', 4, 4, 10, true, 0, 'Synthetic equal ranks');
        $a = (string) Str::uuid();
        $b = (string) Str::uuid();
        $registry->record($owner, $asset->id, $a, 'quantity', 'manual', null, '2047-03-31', '0', 0, 'Synthetic zero');
        $registry->record($owner, $asset->id, $b, 'quantity', 'estimate', null, '2047-03-31', '0.000000000000000001', 0, 'Synthetic tiny quantity');
        $selector = new ObservationSelection();
        $before = $selector->select($owner, $asset->id, 'quantity', null, '2047-04-01', new DateTimeImmutable('2047-04-02T00:00:00Z'), $p['id']);
        $this->assertCount(1, $before['discrepancies']);
        $this->assertSame('selected', $before['status']);
        $this->travelTo(new DateTimeImmutable('2047-04-03T10:00:00Z'));
        $unknown = $registry->record($owner, $asset->id, $a, 'quantity', 'manual', null, '2047-04-01', null, 0, 'Synthetic unknown');
        $result = $selector->select($owner, $asset->id, 'quantity', null, '2047-04-01', new DateTimeImmutable('2047-04-04T00:00:00Z'), $p['id']);
        $this->assertSame('unknown', $result['status']);
        $this->assertSame($unknown['revision_id'], $result['selected']['revision_id']);
        $this->assertCount(2, $result['candidates']);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    public function test_foreign_policy_is_rejected(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $policy = (new ObservationSelectionPolicyRegistry())->record(User::factory()->create(), 'quote', 1, 0, 3, true, 0, 'Synthetic foreign policy');
        $this->expectException(ValidationException::class);
        (new ObservationSelection())->select($owner, $asset->id, 'quote', 'EUR', '2047-04-01', new DateTimeImmutable('2048-01-01T00:00:00Z'), $policy['id']);
    }

    public function test_latest_withdrawn_stream_does_not_resurrect_older_source_values(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $source = (string) Str::uuid();
        $registry = new ObservationRegistry();
        $this->travelTo(new DateTimeImmutable('2047-07-01T10:00:00Z'));
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'quantity', 3, 1, 30, false, 0, 'Synthetic policy')['id'];
        $registry->record($owner, $asset->id, $source, 'quantity', 'manual', null, '2047-06-01', '8', 0, 'Synthetic older');
        $latest = $registry->record($owner, $asset->id, $source, 'quantity', 'manual', null, '2047-06-30', '9', 0, 'Synthetic latest');
        $this->travelTo(new DateTimeImmutable('2047-07-02T10:00:00Z'));
        $withdrawn = $registry->record($owner, $asset->id, $source, 'quantity', 'manual', null, '2047-06-30', null, 1, 'Synthetic withdrawal', true);
        $selector = new ObservationSelection();
        $prior = $selector->select($owner, $asset->id, 'quantity', null, '2047-07-02', new DateTimeImmutable('2047-07-01T23:00:00Z'), $policy);
        $this->assertSame($latest['revision_id'], $prior['selected']['revision_id']);
        $after = $selector->select($owner, $asset->id, 'quantity', null, '2047-07-02', new DateTimeImmutable('2047-07-02T23:00:00Z'), $policy);
        $this->assertSame('unknown', $after['status']);
        $this->assertSame('withdrawn', $after['selected']['state']);
        $this->assertSame($withdrawn['revision_id'], $after['selected']['revision_id']);
        $this->assertNull($after['selected']['value']);
        $this->assertCount(1, $after['candidates']);
        $this->travelBack();
    }


    public function test_declared_quantity_cutoffs_do_not_prove_historical_instrument_identity(): void
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic position', 'type' => 'CRYPTO',
            'crypto_config' => ['coin_id' => 'synthetic-alpha']]);
        $other = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic separate position', 'type' => 'CRYPTO',
            'crypto_config' => ['coin_id' => 'synthetic-alpha']]);
        $source = (string) Str::uuid();
        $registry = new ObservationRegistry();
        $selector = new ObservationSelection();
        $this->travelTo(new DateTimeImmutable('2046-06-01T10:00:00Z'));
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'quantity', 3, 1, 30, true, 0,
            'Synthetic declared quantity policy')['id'];
        $initial = $registry->record($owner, $asset->id, $source, 'quantity', 'manual', null,
            '2046-05-31', '0.000000000000000017', 0, 'Synthetic first quantity');
        $registry->record($owner, $other->id, $source, 'quantity', 'manual', null,
            '2046-05-31', '19', 0, 'Synthetic separate asset');
        $registry->record($owner, $asset->id, $source, 'quantity', 'manual', null,
            '2046-06-02', '23', 0, 'Synthetic future-effective quantity');
        $oldCutoff = new DateTimeImmutable('2046-06-01T10:00:00Z');
        $read = fn (DateTimeImmutable $cutoff) => $selector->select($owner, $asset->id, 'quantity',
            null, '2046-06-01', $cutoff, $policy);
        $before = $read($oldCutoff);
        $this->assertSame($initial['revision_id'], $before['selected']['revision_id']);
        $this->assertSame('0.000000000000000017', $before['selected']['value']);
        $this->assertSame('units', $before['selected']['unit']);
        $this->assertNull($before['selected']['currency']);
        $this->assertNull($before['selected']['verified_at']);
        $this->assertFalse($before['qualified']);
        $this->assertCount(1, $before['candidates']);

        $this->travelTo(new DateTimeImmutable('2046-06-03T10:00:00Z'));
        $updated = $registry->record($owner, $asset->id, $source, 'quantity', 'manual', null,
            '2046-05-31', '0', 1, 'Synthetic late correction');
        $newCutoff = new DateTimeImmutable('2046-06-03T10:00:00Z');
        $after = $read($newCutoff);
        $this->assertSame($updated['revision_id'], $after['selected']['revision_id']);
        $this->assertSame('0', $after['selected']['value']);
        $this->assertFalse($after['qualified']);
        $this->assertSame($before, $read($oldCutoff));
        // Current mutable alias is not stored in the observation stream. A
        // change does not constitute a versioned historical instrument binding.
        $asset->update(['crypto_config' => ['coin_id' => 'synthetic-beta']]);
        $this->assertSame($after, $read($newCutoff));
        $this->assertSame($before, $read($oldCutoff));
        $this->assertArrayNotHasKey('instrument_id', $after['selected']);
        $this->assertArrayNotHasKey('instrument_version', $after['selected']);
        $this->assertArrayNotHasKey('recorded_at', $after['selected']);
        $this->assertDatabaseCount('observation_streams', 3);
        $this->assertDatabaseCount('observation_revisions', 4);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    public function test_currency_scope_is_applied_before_history_cap_without_relaxing_the_bound(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $registry = new ObservationRegistry();
        $selector = new ObservationSelection();
        $this->travelTo(new DateTimeImmutable('2049-01-02T10:00:00Z'));
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'cash_balance', 5, 2, 7, true, 0,
            'Synthetic scoped policy')['id'];
        $source = (string) Str::uuid();
        $eur = $registry->record($owner, $asset->id, $source, 'cash_balance', 'manual', 'EUR',
            '2049-01-01', '17', 0, 'Synthetic selected currency');
        $cutoff = new DateTimeImmutable('2049-01-03T00:00:00Z');
        $read = fn () => $selector->select($owner, $asset->id, 'cash_balance', 'EUR', '2049-01-02', $cutoff, $policy);
        $before = $read();
        $this->assertSame($eur['revision_id'], $before['selected']['revision_id']);

        // Structural synthetic stress fixture, not a financial source import.
        // PostgreSQL triggers and constraints remain enabled.
        DB::insert("INSERT INTO observation_streams (id, user_id, asset_id, source_id, metric, provenance, unit, currency, effective_on)
            SELECT md5('scope-stream-' || n)::uuid, ?, ?, md5('scope-source-' || n)::uuid,
                'cash_balance', 'manual', 'money', 'USD', '2049-01-01'::date
            FROM generate_series(1, 10000) AS n", [$owner->id, $asset->id]);
        DB::insert("INSERT INTO observation_revisions (id, stream_id, version, exact_value, state, known_at, payload_digest, encrypted_reason)
            SELECT md5('scope-revision-' || n)::uuid, md5('scope-stream-' || n)::uuid, 1, '19', 'recorded',
                '2049-01-02T10:00:00Z'::timestamptz, ?, ?
            FROM generate_series(1, 10000) AS n",
            [hash('sha256', 'synthetic structural scope'), 'synthetic structural fixture']);

        $this->assertSame($before, $read());
        $this->assertCount(10000, $registry->candidatesForCurrency($owner, $asset->id, 'cash_balance', 'USD', '2049-01-02', $cutoff, true));
        try {
            $registry->candidates($owner, $asset->id, 'cash_balance', '2049-01-02', $cutoff, true);
            $this->fail('Unscoped history limit relaxed.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('observation', $error->errors());
        }

        $registry->record($owner, $asset->id, (string) Str::uuid(), 'cash_balance', 'manual', 'USD',
            '2049-01-01', '23', 0, 'Synthetic excess scope');
        try {
            $selector->select($owner, $asset->id, 'cash_balance', 'USD', '2049-01-02', $cutoff, $policy);
            $this->fail('Scoped history limit relaxed.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('observation', $error->errors());
        }
        $this->assertSame($before, $read());
        $this->assertFalse($read()['qualified']);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    public function test_discrepancies_compare_exact_decimal_values_not_stored_spelling(): void
    {
        $owner = User::factory()->create();
        $registry = new ObservationRegistry();
        $selector = new ObservationSelection();
        $this->travelTo(new DateTimeImmutable('2052-06-02T10:00:00Z'));
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'quantity', 3, 3, 7, true, 0,
            'Synthetic exact comparison policy')['id'];
        $cutoff = new DateTimeImmutable('2052-06-03T00:00:00Z');
        foreach ([
            ['17', '17.000', '17.000000000000000001'],
            ['0', '-0.000000000000000000', '-0.000000000000000001'],
            ['-31.2', '-31.2000', '-31.200000000000000001'],
            ['123456789012345678901234567890.00000000000000001',
                '123456789012345678901234567890.000000000000000010',
                '123456789012345678901234567890.000000000000000011'],
        ] as [$canonical, $equivalent, $different]) {
            $asset = $this->asset($owner);
            $a = $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null,
                '2052-06-01', $canonical, 0, 'Synthetic canonical quantity');
            $b = $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null,
                '2052-06-01', $canonical, 0, 'Synthetic alternate source');
            // Characterize an allowed immutable storage representation, without
            // bypassing constraints or modifying the existing historical row.
            $row = (array) DB::table('observation_revisions')->where('id', $b['revision_id'])->first();
            $id = (string) Str::uuid();
            DB::table('observation_revisions')->insert(array_replace($row, [
                'id' => $id, 'version' => 2, 'exact_value' => $equivalent,
                'payload_digest' => hash('sha256', json_encode([$equivalent, 'recorded', 'Synthetic alternate source'], JSON_THROW_ON_ERROR)),
            ]));
            $read = fn () => $selector->select($owner, $asset->id, 'quantity', null, '2052-06-02', $cutoff, $policy);
            $same = $read();
            $this->assertCount(2, $same['candidates']);
            $this->assertSame([], $same['discrepancies']);
            $this->assertContains($equivalent, array_column($same['candidates'], 'value'));
            $this->assertFalse($same['qualified']);
            $this->assertDatabaseHas('observation_revisions', ['id' => $id, 'exact_value' => $equivalent]);
            $c = $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null,
                '2052-06-01', $different, 0, 'Synthetic distinct exact quantity');
            $result = $read();
            $this->assertCount(3, $result['candidates']);
            $selected = $result['selected']['revision_id'];
            $expected = $selected === $c['revision_id'] ? [$a['revision_id'], $id] : [$c['revision_id']];
            $actual = array_column($result['discrepancies'], 'other_revision_id');
            sort($expected, SORT_STRING);
            sort($actual, SORT_STRING);
            $this->assertSame($expected, $actual);
            $this->assertFalse($result['qualified']);
        }
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }
}
