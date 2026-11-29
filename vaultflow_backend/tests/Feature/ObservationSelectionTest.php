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
}
