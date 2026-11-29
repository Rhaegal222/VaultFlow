<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Reconciliation\ObservationRegistry;
use App\Services\Reconciliation\ObservationReview;
use App\Services\Reconciliation\ObservationSelection;
use App\Services\Reconciliation\ObservationSelectionPolicyRegistry;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ObservationReviewTest extends TestCase
{
    use RefreshDatabase;

    private function asset(User $owner): Asset
    {
        return Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic review asset', 'type' => 'LIQUIDITY']);
    }

    public function test_pin_is_time_bounded_stale_and_invalidated_by_new_evidence(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $registry = new ObservationRegistry();
        $selector = new ObservationSelection();
        $review = new ObservationReview();
        $source = (string) Str::uuid();
        $this->travelTo(new DateTimeImmutable('2048-05-01T10:00:00Z'));
        $old = $registry->record($owner, $asset->id, $source, 'cash_balance', 'estimate', 'EUR', '2048-03-01', '42', 0, 'Synthetic old');
        $fresh = $registry->record($owner, $asset->id, (string) Str::uuid(), 'cash_balance', 'manual', 'EUR', '2048-05-01', '43', 0, 'Synthetic fresh');
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'cash_balance', 5, 2, 5, true, 0, 'Synthetic policy')['id'];
        $this->travelTo(new DateTimeImmutable('2048-05-02T10:00:00Z'));
        $pin = $review->pin($owner, $asset->id, 'cash_balance', 'EUR', $policy, $old['revision_id'], '2048-05-02', '2048-05-10', 0, 'Synthetic reviewed preference');
        $this->assertTrue($review->pin($owner, $asset->id, 'cash_balance', 'EUR', $policy, $old['revision_id'], '2048-05-02', '2048-05-10', 0, 'Synthetic reviewed preference')['replayed']);
        $selected = $selector->select($owner, $asset->id, 'cash_balance', 'EUR', '2048-05-03', new DateTimeImmutable('2048-05-03T00:00:00Z'), $policy);
        $this->assertSame($pin['id'], $selected['pin']['id']);
        $this->assertSame($old['revision_id'], $selected['selected']['revision_id']);
        $this->assertSame('stale', $selected['selected']['freshness']);
        $this->assertFalse($selected['qualified']);
        $before = $selector->select($owner, $asset->id, 'cash_balance', 'EUR', '2048-05-03', new DateTimeImmutable('2048-05-01T23:00:00Z'), $policy);
        $this->assertNull($before['pin']);
        $this->assertSame($fresh['revision_id'], $before['selected']['revision_id']);
        $this->assertNull($selector->select($owner, $asset->id, 'cash_balance', 'EUR', '2048-05-11', new DateTimeImmutable('2048-05-03T00:00:00Z'), $policy)['pin']);
        $this->travelTo(new DateTimeImmutable('2048-05-04T10:00:00Z'));
        $registry->record($owner, $asset->id, $source, 'cash_balance', 'estimate', 'EUR', '2048-03-01', '44', 1, 'Synthetic correction');
        $after = $selector->select($owner, $asset->id, 'cash_balance', 'EUR', '2048-05-05', new DateTimeImmutable('2048-05-05T00:00:00Z'), $policy);
        $this->assertNull($after['pin']);
        $this->assertSame($fresh['revision_id'], $after['selected']['revision_id']);
        $this->assertDatabaseCount('observation_selection_pins', 1);
        $this->travelBack();
    }

    public function test_acknowledgement_binds_exact_pair_and_does_not_hide_conflict(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $registry = new ObservationRegistry();
        $selector = new ObservationSelection();
        $review = new ObservationReview();
        $source = (string) Str::uuid();
        $this->travelTo(new DateTimeImmutable('2048-06-01T10:00:00Z'));
        $a = $registry->record($owner, $asset->id, $source, 'quantity', 'manual', null, '2048-06-01', '2', 0, 'Synthetic A');
        $b = $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null, '2048-06-01', '3', 0, 'Synthetic B');
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'quantity', 3, 1, 5, true, 0, 'Synthetic policy')['id'];
        $this->travelTo(new DateTimeImmutable('2048-06-02T10:00:00Z'));
        $ack = $review->acknowledge($owner, $asset->id, 'quantity', null, $policy, $a['revision_id'], $b['revision_id'], '2048-06-02', 'Synthetic reviewed difference');
        $this->assertTrue($review->acknowledge($owner, $asset->id, 'quantity', null, $policy, $b['revision_id'], $a['revision_id'], '2048-06-02', 'Synthetic reviewed difference')['replayed']);
        $result = $selector->select($owner, $asset->id, 'quantity', null, '2048-06-02', new DateTimeImmutable('2048-06-03T00:00:00Z'), $policy);
        $this->assertCount(1, $result['discrepancies']);
        $this->assertSame($ack['id'], $result['discrepancies'][0]['acknowledgement_id']);
        $this->assertTrue($result['discrepancies'][0]['acknowledged']);
        $old = $selector->select($owner, $asset->id, 'quantity', null, '2048-06-02', new DateTimeImmutable('2048-06-01T23:00:00Z'), $policy);
        $this->assertFalse($old['discrepancies'][0]['acknowledged']);
        $this->travelTo(new DateTimeImmutable('2048-06-04T10:00:00Z'));
        $registry->record($owner, $asset->id, $source, 'quantity', 'manual', null, '2048-06-01', '4', 1, 'Synthetic amended A');
        $new = $selector->select($owner, $asset->id, 'quantity', null, '2048-06-04', new DateTimeImmutable('2048-06-05T00:00:00Z'), $policy);
        $this->assertCount(1, $new['discrepancies']);
        $this->assertFalse($new['discrepancies'][0]['acknowledged']);
        $this->assertDatabaseCount('observation_discrepancy_reviews', 1);
        $this->travelBack();
    }

    public function test_foreign_pin_is_rejected(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $record = (new ObservationRegistry())->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null, '2022-01-01', '3', 0, 'Synthetic observation');
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'quantity', 2, 1, 7, false, 0, 'Synthetic policy')['id'];
        $this->expectException(ValidationException::class);
        (new ObservationReview())->pin(User::factory()->create(), $asset->id, 'quantity', null, $policy, $record['revision_id'], '2022-01-02', '2022-01-03', 0, 'Foreign review');
    }
}
