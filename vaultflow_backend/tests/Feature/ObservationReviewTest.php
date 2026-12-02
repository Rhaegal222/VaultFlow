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

    public function test_sql_history_guards_and_review_scope_preserve_observation_evidence(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $asset = $this->asset($owner);
        $foreign = $this->asset($other);
        $registry = new ObservationRegistry();
        $a = $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null, '2021-01-01', '2', 0, 'Synthetic A');
        $b = $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null, '2021-01-01', '3', 0, 'Synthetic B');
        $c = $registry->record($other, $foreign->id, (string) Str::uuid(), 'quantity', 'manual', null, '2021-01-01', '4', 0, 'Synthetic foreign');
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'quantity', 2, 1, 7, false, 0, 'Synthetic policy')['id'];
        $review = new ObservationReview();
        $pin = $review->pin($owner, $asset->id, 'quantity', null, $policy, $a['revision_id'], '2021-01-02', '2021-01-03', 0, 'Synthetic pin')['id'];
        $ack = $review->acknowledge($owner, $asset->id, 'quantity', null, $policy, $a['revision_id'], $b['revision_id'], '2021-01-02', 'Synthetic discrepancy')['id'];
        $db = \Illuminate\Support\Facades\DB::class;
        $pinRow = (array) $db::table('observation_selection_pins')->where('id', $pin)->first();
        $this->rejectSql(fn () => $db::table('observation_selection_pins')->insert(array_replace($pinRow, [
            'id' => (string) Str::uuid(), 'version' => 2, 'revision_id' => $c['revision_id'],
        ])));
        $disc = (array) $db::table('observation_discrepancy_reviews')->where('id', $ack)->first();
        $pair = [$a['revision_id'], $c['revision_id']];
        sort($pair, SORT_STRING);
        $this->rejectSql(fn () => $db::table('observation_discrepancy_reviews')->insert(array_replace($disc, [
            'id' => (string) Str::uuid(), 'revision_a' => $pair[0], 'revision_b' => $pair[1],
        ])));
        foreach ([
            ['observation_streams', $a['stream_id'], 'effective_on', '2020-01-01'],
            ['observation_revisions', $a['revision_id'], 'exact_value', '9'],
            ['observation_selection_policies', $policy, 'manual_rank', 99],
            ['observation_selection_pins', $pin, 'valid_through', '2021-01-04'],
            ['observation_discrepancy_reviews', $ack, 'known_at', now()->subDay()],
        ] as [$table, $id, $column, $value]) {
            $this->rejectSql(fn () => $db::table($table)->where('id', $id)->update([$column => $value]));
            $this->rejectSql(fn () => $db::table($table)->where('id', $id)->delete());
            $this->assertDatabaseHas($table, ['id' => $id]);
        }
        $this->assertDatabaseCount('observation_selection_pins', 1);
        $this->assertDatabaseCount('observation_discrepancy_reviews', 1);
        $owner->delete();
        $this->assertDatabaseCount('observation_streams', 1);
        $this->assertDatabaseCount('observation_revisions', 1);
        $this->assertDatabaseCount('observation_selection_policies', 0);
        $this->assertDatabaseCount('observation_selection_pins', 0);
        $this->assertDatabaseCount('observation_discrepancy_reviews', 0);
        $this->assertDatabaseHas('observation_revisions', ['id' => $c['revision_id']]);
    }

    private function rejectSql(callable $write): void
    {
        try {
            \Illuminate\Support\Facades\DB::transaction($write);
        } catch (\Illuminate\Database\QueryException $e) {
            $this->assertSame('23514', $e->errorInfo[0]);
            return;
        }
        $this->fail('Invalid direct observation write accepted.');
    }

    public function test_sql_chronology_and_candidate_membership_reject_stale_or_future_review_inputs(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $source = (string) Str::uuid();
        $registry = new ObservationRegistry();
        $policies = new ObservationSelectionPolicyRegistry();
        $review = new ObservationReview();
        $db = \Illuminate\Support\Facades\DB::class;
        $this->travelTo(new DateTimeImmutable('2048-08-01T10:00:00Z'));
        $a = $registry->record($owner, $asset->id, $source, 'quantity', 'manual', null, '2048-07-01', '2', 0, 'Synthetic initial');
        $b = $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null, '2048-07-01', '3', 0, 'Synthetic comparable');
        $policy = $policies->record($owner, 'quantity', 2, 1, 90, false, 0, 'Synthetic policy')['id'];
        $this->travelTo(new DateTimeImmutable('2048-08-02T10:00:00Z'));
        $pin = $review->pin($owner, $asset->id, 'quantity', null, $policy, $a['revision_id'], '2048-08-02', '2048-08-10', 0, 'Synthetic pin')['id'];
        $ack = $review->acknowledge($owner, $asset->id, 'quantity', null, $policy, $a['revision_id'], $b['revision_id'], '2048-08-02', 'Synthetic discrepancy')['id'];
        $this->assertDatabaseHas('observation_discrepancy_reviews', ['id' => $ack, 'effective_cutoff' => '2048-08-02']);

        $this->travelTo(new DateTimeImmutable('2048-08-03T10:00:00Z'));
        $next = $registry->record($owner, $asset->id, $source, 'quantity', 'manual', null, '2048-07-01', '4', 1, 'Synthetic correction');
        $revision = (array) $db::table('observation_revisions')->where('id', $next['revision_id'])->first();
        foreach ([['version' => 4], ['version' => 3, 'known_at' => '2048-08-01 09:00:00+00']] as $changes) {
            $this->rejectSql(fn () => $db::table('observation_revisions')->insert(array_replace($revision, ['id' => (string) Str::uuid()], $changes)));
        }
        $policyRow = (array) $db::table('observation_selection_policies')->where('id', $policy)->first();
        $this->rejectSql(fn () => $db::table('observation_selection_policies')->insert(array_replace($policyRow, [
            'id' => (string) Str::uuid(), 'version' => 2, 'known_at' => '2048-07-31 10:00:00+00',
        ])));
        $pinRow = (array) $db::table('observation_selection_pins')->where('id', $pin)->first();
        $this->rejectSql(fn () => $db::table('observation_selection_pins')->insert(array_replace($pinRow, [
            'id' => (string) Str::uuid(), 'version' => 2, 'known_at' => now(), 'revision_id' => $a['revision_id'],
        ])));
        $newPin = $review->pin($owner, $asset->id, 'quantity', null, $policy, $next['revision_id'], '2048-08-03', '2048-08-10', 1, 'Synthetic updated pin');
        $this->assertSame(2, $newPin['version']);

        $latest = $registry->record($owner, $asset->id, $source, 'quantity', 'manual', null, '2048-07-02', null, 0, 'Synthetic later unknown');
        $this->assertDatabaseHas('observation_revisions', ['id' => $latest['revision_id'], 'exact_value' => null]);
        $this->rejectSql(fn () => $db::table('observation_selection_pins')->insert(array_replace($pinRow, [
            'id' => (string) Str::uuid(), 'version' => 3, 'known_at' => now(), 'revision_id' => $next['revision_id'],
        ])));
        $disc = (array) $db::table('observation_discrepancy_reviews')->where('id', $ack)->first();
        $pair = [$next['revision_id'], $b['revision_id']];
        sort($pair, SORT_STRING);
        $this->rejectSql(fn () => $db::table('observation_discrepancy_reviews')->insert(array_replace($disc, [
            'id' => (string) Str::uuid(), 'revision_a' => $pair[0], 'revision_b' => $pair[1], 'known_at' => now(),
        ])));
        $old = (new ObservationSelection())->select($owner, $asset->id, 'quantity', null, '2048-08-02', new DateTimeImmutable('2048-08-02T23:00:00Z'), $policy);
        $this->assertSame($a['revision_id'], $old['selected']['revision_id']);
        $this->assertSame($ack, $old['discrepancies'][0]['acknowledgement_id']);
        $this->assertFalse($old['qualified']);
        $this->assertDatabaseCount('observation_revisions', 4);
        $this->assertDatabaseCount('observation_selection_pins', 2);
        $this->assertDatabaseCount('observation_discrepancy_reviews', 1);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    public function test_original_review_evidence_survives_same_instant_new_source_and_replay(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $registry = new ObservationRegistry();
        $review = new ObservationReview();
        $evidence = new \App\Services\Reconciliation\ObservationReviewEvidence();
        $instant = new DateTimeImmutable('2049-01-03T10:00:00Z');
        $this->travelTo($instant);
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'quantity', 3, 3, 30, true, 0, 'Synthetic policy')['id'];
        $a = $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null, '2049-01-01', '2', 0, 'Synthetic A');
        $b = $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null, '2049-01-01', '3', 0, 'Synthetic B');
        $pin = $review->pin($owner, $asset->id, 'quantity', null, $policy, $a['revision_id'], '2049-01-03', '2049-01-10', 0, 'Synthetic pin')['id'];
        $ack = $review->acknowledge($owner, $asset->id, 'quantity', null, $policy, $a['revision_id'], $b['revision_id'], '2049-01-03', 'Synthetic discrepancy')['id'];
        $pinEvidence = $evidence->read($owner, 'pin', $pin);
        $ackEvidence = $evidence->read($owner, 'discrepancy', $ack);
        $this->assertSame('captured', $pinEvidence['status']);
        $this->assertNull($pinEvidence['snapshot']['selection_before_review']['pin']);
        $this->assertCount(2, $pinEvidence['snapshot']['selection_before_review']['candidates']);
        $this->assertSame(3, $pinEvidence['snapshot']['policy']['manual_rank']);
        $this->assertSame($pin, $ackEvidence['snapshot']['selection_before_review']['pin']['id']);
        $this->assertFalse($ackEvidence['snapshot']['selection_before_review']['discrepancies'][0]['acknowledged']);
        $this->assertFalse($ackEvidence['posting_authority']);
        // Same instant, later command: a new in-scope source invalidates the old pin.
        $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null, '2049-01-02', '4', 0, 'Synthetic same instant source');
        $after = (new ObservationSelection())->select($owner, $asset->id, 'quantity', null, '2049-01-03', $instant, $policy);
        $this->assertNull($after['pin']);
        $this->assertCount(3, $after['candidates']);
        $this->assertSame($pinEvidence, $evidence->read($owner, 'pin', $pin));
        $this->assertSame($ackEvidence, $evidence->read($owner, 'discrepancy', $ack));
        $this->assertTrue($review->pin($owner, $asset->id, 'quantity', null, $policy, $a['revision_id'], '2049-01-03', '2049-01-10', 0, 'Synthetic pin')['replayed']);
        $this->assertTrue($review->acknowledge($owner, $asset->id, 'quantity', null, $policy, $b['revision_id'], $a['revision_id'], '2049-01-03', 'Synthetic discrepancy')['replayed']);
        $db = \Illuminate\Support\Facades\DB::class;
        $this->rejectSql(fn () => $db::table('observation_selection_pins')->where('id', $pin)->update(['evidence_snapshot' => 'Synthetic invalid rewrite']));
        \Laravel\Sanctum\Sanctum::actingAs($owner, ['*']);
        $path = '/api/v1/documents/reconciliation/observations/review-evidence/pin/'.$pin;
        $response = $this->getJson($path)->assertOk()->assertJsonPath('data.status', 'captured')
            ->assertJsonPath('data.snapshot.selection_before_review.candidate_count', 2)
            ->assertJsonMissingPath('data.snapshot.selection_before_review.candidates')
            ->assertJsonMissingPath('data.snapshot.scope.user_id')
            ->assertJsonPath('data.qualified', false);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        \Laravel\Sanctum\Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson($path)->assertNotFound();
        \Laravel\Sanctum\Sanctum::actingAs($owner, ['issue:2fa']);
        $this->getJson($path)->assertForbidden();
        $this->assertDatabaseCount('observation_selection_pins', 1);
        $this->assertDatabaseCount('observation_discrepancy_reviews', 1);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    public function test_review_lifecycle_isolated_by_currency_metric_asset_and_exact_revision(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $otherAsset = $this->asset($owner);
        $registry = new ObservationRegistry();
        $policies = new ObservationSelectionPolicyRegistry();
        $selector = new ObservationSelection();
        $review = new ObservationReview();
        $instant = new DateTimeImmutable('2051-04-03T10:00:00Z');
        $this->travelTo($instant);
        $policy = $policies->record($owner, 'cash_balance', 4, 4, 30, true, 0, 'Synthetic cash policy')['id'];
        $quantityPolicy = $policies->record($owner, 'quantity', 4, 4, 30, true, 0, 'Synthetic quantity policy')['id'];
        $source = (string) Str::uuid();
        $a = $registry->record($owner, $asset->id, $source, 'cash_balance', 'manual', 'EUR', '2051-04-01', '17', 0, 'Synthetic A');
        $b = $registry->record($owner, $asset->id, (string) Str::uuid(), 'cash_balance', 'estimate', 'EUR', '2051-04-01', '19', 0, 'Synthetic B');
        $usd = $registry->record($owner, $asset->id, $source, 'cash_balance', 'manual', 'USD', '2051-04-02', '23', 0, 'Synthetic separate denomination');
        $quantity = $registry->record($owner, $asset->id, $source, 'quantity', 'manual', null, '2051-04-01', '0', 0, 'Synthetic zero units');
        $pin = $review->pin($owner, $asset->id, 'cash_balance', 'EUR', $policy, $a['revision_id'], '2051-04-03', '2051-04-10', 0, 'Synthetic EUR pin')['id'];
        $ack = $review->acknowledge($owner, $asset->id, 'cash_balance', 'EUR', $policy, $a['revision_id'], $b['revision_id'], '2051-04-03', 'Synthetic EUR conflict')['id'];
        $read = fn (DateTimeImmutable $known) => $selector->select($owner, $asset->id, 'cash_balance', 'EUR', '2051-04-05', $known, $policy);
        $before = $read($instant);
        $this->assertSame($pin, $before['pin']['id']);
        $this->assertSame($a['revision_id'], $before['selected']['revision_id']);
        $this->assertCount(2, $before['candidates']);
        $this->assertCount(1, $before['discrepancies']);
        $this->assertSame($ack, $before['discrepancies'][0]['acknowledgement_id']);
        $this->assertFalse($before['qualified']);

        foreach ([$usd['revision_id'], $quantity['revision_id']] as $excluded) {
            try {
                $review->pin($owner, $asset->id, 'cash_balance', 'EUR', $policy, $excluded, '2051-04-03', '2051-04-10', 1, 'Synthetic invalid scope');
                $this->fail('Out-of-scope pin accepted.');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey('review', $error->errors());
            }
            try {
                $review->acknowledge($owner, $asset->id, 'cash_balance', 'EUR', $policy, $a['revision_id'], $excluded, '2051-04-03', 'Synthetic invalid pair');
                $this->fail('Out-of-scope discrepancy accepted.');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey('review', $error->errors());
            }
        }

        // Even writes at the exact pin instant must not invalidate another scope.
        $registry->record($owner, $asset->id, $source, 'cash_balance', 'manual', 'USD', '2051-04-02', null, 1, 'Synthetic USD withdrawal', true);
        $registry->record($owner, $otherAsset->id, $source, 'cash_balance', 'manual', 'EUR', '2051-04-02', '29', 0, 'Synthetic other asset');
        $registry->record($owner, $asset->id, $source, 'quantity', 'manual', null, '2051-04-01', '31', 1, 'Synthetic quantity correction');
        $this->assertSame($before, $read($instant));
        $dollar = $selector->select($owner, $asset->id, 'cash_balance', 'USD', '2051-04-05', $instant, $policy);
        $this->assertSame('unknown', $dollar['status']);
        $this->assertSame('withdrawn', $dollar['selected']['state']);
        $this->assertNull($dollar['pin']);
        $this->assertSame([], $dollar['discrepancies']);
        $units = $selector->select($owner, $asset->id, 'quantity', null, '2051-04-05', $instant, $quantityPolicy);
        $this->assertSame('31', $units['selected']['value']);
        $this->assertNull($units['selected']['currency']);
        $this->assertNull($units['pin']);
        $this->assertFalse($units['qualified']);

        $later = new DateTimeImmutable('2051-04-04T10:00:00Z');
        $this->travelTo($later);
        $registry->record($owner, $asset->id, $source, 'cash_balance', 'manual', 'USD', '2051-04-03', '37', 0, 'Synthetic later USD');
        $unchanged = $read($later);
        $this->assertSame($pin, $unchanged['pin']['id']);
        $this->assertSame($ack, $unchanged['discrepancies'][0]['acknowledgement_id']);
        $withdrawn = $registry->record($owner, $asset->id, $source, 'cash_balance', 'manual', 'EUR', '2051-04-01', null, 1, 'Synthetic EUR withdrawal', true);
        $after = $read($later);
        $this->assertNull($after['pin']);
        $this->assertCount(2, $after['candidates']);
        $this->assertSame([], $after['discrepancies']);
        $tombstones = array_values(array_filter($after['candidates'], fn ($row) => $row['revision_id'] === $withdrawn['revision_id']));
        $this->assertCount(1, $tombstones);
        $this->assertSame('withdrawn', $tombstones[0]['state']);
        $this->assertNull($tombstones[0]['value']);
        $this->assertNotContains($a['revision_id'], array_column($after['candidates'], 'revision_id'));
        $this->assertFalse($after['qualified']);
        $this->assertSame($before, $read($instant));
        $this->assertDatabaseCount('observation_selection_pins', 1);
        $this->assertDatabaseCount('observation_discrepancy_reviews', 1);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }
}
