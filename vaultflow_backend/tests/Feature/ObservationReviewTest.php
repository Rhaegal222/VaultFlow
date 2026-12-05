<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Reconciliation\ObservationRegistry;
use App\Services\Reconciliation\ObservationReview;
use App\Services\Reconciliation\ObservationReviewEvidence;
use App\Services\Reconciliation\ObservationSelection;
use App\Services\Reconciliation\ObservationSelectionPolicyRegistry;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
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

    public function test_dense_unrelated_review_history_does_not_exhaust_selected_pair_lookup(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $registry = new ObservationRegistry();
        $selector = new ObservationSelection();
        $review = new ObservationReview();
        $this->travelTo(new DateTimeImmutable('2053-05-02T10:00:00Z'));
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'quantity', 3, 3, 30, true, 0,
            'Synthetic pair policy')['id'];
        // Structural fixture with PostgreSQL history, scope and candidate guards enabled.
        DB::insert("INSERT INTO observation_streams (id, user_id, asset_id, source_id, metric, provenance, unit, currency, effective_on)
            SELECT md5('pair-stream-' || n)::uuid, ?, ?, md5('pair-source-' || n)::uuid,
                'quantity', 'manual', 'units', NULL, '2053-05-01'::date
            FROM generate_series(1, 143) AS n", [$owner->id, $asset->id]);
        DB::insert("INSERT INTO observation_revisions (id, stream_id, version, exact_value, state, known_at, payload_digest, encrypted_reason)
            SELECT md5('pair-revision-' || n)::uuid, md5('pair-stream-' || n)::uuid, 1, (100+n)::text, 'recorded',
                '2053-05-02T10:00:00Z'::timestamptz, ?, ?
            FROM generate_series(1, 143) AS n", [hash('sha256', 'synthetic pair fixture'), 'synthetic structural fixture']);
        $this->travelTo(new DateTimeImmutable('2053-05-03T10:00:00Z'));
        $anchor = $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null,
            '2053-05-01', '17', 0, 'Synthetic selected quantity')['revision_id'];
        $historical = new DateTimeImmutable('2053-05-03T10:00:00Z');
        $read = fn (DateTimeImmutable $known) => $selector->select($owner, $asset->id, 'quantity', null, '2053-05-04', $known, $policy);
        $before = $read($historical);
        $this->assertSame($anchor, $before['selected']['revision_id']);
        $this->assertCount(143, $before['discrepancies']);
        $this->assertCount(144, $before['candidates']);

        $this->travelTo(new DateTimeImmutable('2053-05-04T10:00:00Z'));
        DB::insert("INSERT INTO observation_discrepancy_reviews
            (id, user_id, asset_id, policy_id, metric, currency_key, known_at, payload_digest, encrypted_reason, revision_a, revision_b, effective_cutoff)
            SELECT md5('pair-review-' || a.id::text || b.id::text)::uuid, sa.user_id, sa.asset_id, ?,
                'quantity', '---', '2053-05-04T10:00:00Z'::timestamptz, ?, ?, a.id, b.id, '2053-05-04'::date
            FROM observation_revisions a JOIN observation_streams sa ON sa.id = a.stream_id
            JOIN observation_streams sb ON sb.user_id = sa.user_id AND sb.asset_id = sa.asset_id AND sb.metric = sa.metric
            JOIN observation_revisions b ON b.stream_id = sb.id AND a.id < b.id
            WHERE sa.user_id = ? AND sa.asset_id = ? AND a.id <> ? AND b.id <> ?",
            [$policy, hash('sha256', 'synthetic dense pair fixture'), 'synthetic structural fixture',
                $owner->id, $asset->id, $anchor, $anchor]);
        $this->assertDatabaseCount('observation_discrepancy_reviews', 10153);
        $now = new DateTimeImmutable('2053-05-04T10:00:00Z');
        $dense = $read($now);
        $this->assertSame($before['discrepancies'], $dense['discrepancies']);
        $this->assertSame($anchor, $dense['selected']['revision_id']);
        $ids = array_column($dense['discrepancies'], 'other_revision_id');
        sort($ids, SORT_STRING);
        $expected = [];
        foreach ([$ids[0], $ids[count($ids)-1]] as $id) {
            $expected[$id] = $review->acknowledge($owner, $asset->id, 'quantity', null, $policy,
                $anchor, $id, '2053-05-04', 'Synthetic selected pair')['id'];
        }
        $after = $read($now);
        $this->assertCount(143, $after['discrepancies']);
        foreach ($after['discrepancies'] as $conflict) {
            $id = $conflict['other_revision_id'];
            $this->assertSame($anchor, $conflict['selected_revision_id']);
            $this->assertSame($expected[$id] ?? null, $conflict['acknowledgement_id']);
            $this->assertSame(isset($expected[$id]), $conflict['acknowledged']);
        }
        $this->assertSame($before, $read($historical));
        Sanctum::actingAs($owner, ['*']);
        $response = $this->postJson('/api/v1/documents/reconciliation/observations/select', [
            'asset_id' => $asset->id, 'metric' => 'quantity', 'currency' => null, 'policy_id' => $policy,
            'effective_cutoff' => '2053-05-04', 'knowledge_cutoff' => '2053-05-04T10:00:00+00:00',
        ])->assertOk()->assertJsonPath('data.candidate_count', 144)
            ->assertJsonMissingPath('data.candidates')->assertJsonPath('data.qualified', false)
            ->assertJsonCount(143, 'data.discrepancies');
        $this->assertSame($after['discrepancies'], $response->json('data.discrepancies'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertDatabaseCount('observation_discrepancy_reviews', 10155);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    public function test_snapshot_decoder_rejects_malformed_cutoffs_digest_and_oversize_plaintext(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $instant = new DateTimeImmutable('2054-02-02T10:11:12.123456Z');
        $this->travelTo($instant);
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'quantity', 3, 3, 7, true, 0,
            'Synthetic integrity policy')['id'];
        $revision = (new ObservationRegistry())->record($owner, $asset->id, (string) Str::uuid(), 'quantity',
            'manual', null, '2054-02-01', '17', 0, 'Synthetic integrity observation')['revision_id'];
        $pin = (new ObservationReview())->pin($owner, $asset->id, 'quantity', null, $policy, $revision,
            '2054-02-02', '2054-02-08', 0, 'Synthetic integrity pin')['id'];
        $service = new ObservationReviewEvidence();
        $row = DB::table('observation_selection_pins')->where('id', $pin)->first();
        $original = $service->decode($row, 'pin');
        $this->assertSame('2054-02-02T10:11:12.123456+00:00', $original['selection_before_review']['knowledge_cutoff']);
        $this->assertSame($original, $service->read($owner, 'pin', $pin)['snapshot']);
        // Mutate only disposable row objects. Persisted immutable history stays untouched.
        $reject = function (object $candidate) use ($service): void {
            try {
                $service->decode($candidate, 'pin');
                $this->fail('Invalid original review evidence accepted.');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey('evidence', $error->errors());
            }
        };
        $badDigest = clone $row;
        $badDigest->evidence_snapshot_digest = str_repeat('0', 64);
        $reject($badDigest);
        foreach ([null, 123, [], 'not-a-date', 'now', '2054-02-30T10:11:12.123456+00:00',
            '2054-02-02T10:11:12.123457+00:00', "2054-02-02T10:11:12.123456+00:00\0"] as $cutoff) {
            $payload = $original;
            $payload['selection_before_review']['knowledge_cutoff'] = $cutoff;
            $plain = json_encode($payload, JSON_THROW_ON_ERROR);
            $invalid = clone $row;
            $invalid->evidence_snapshot = Crypt::encryptString($plain);
            $invalid->evidence_snapshot_digest = hash('sha256', $plain);
            $reject($invalid);
        }
        // Authenticated disposable payloads with invalid list and identity shapes.
        $id = $original['selection_before_review']['candidates'][0]['revision_id'];
        foreach ([
            ['same_instant_revision_ids', [['nested']]],
            ['same_instant_revision_ids', ['wrong' => $id]],
            ['same_instant_revision_ids', ['not-a-uuid']],
            ['same_instant_revision_ids', [$id, $id]],
            ['candidates', ['wrong' => $original['selection_before_review']['candidates'][0]]],
            ['candidates', [false]],
            ['candidates', [['revision_id' => ['nested']]]],
            ['candidates', array_fill(0, 2, $original['selection_before_review']['candidates'][0])],
        ] as [$field, $value]) {
            $payload = $original;
            if ($field === 'candidates') {
                $payload['selection_before_review'][$field] = $value;
            } else {
                $payload[$field] = $value;
            }
            $plain = json_encode($payload, JSON_THROW_ON_ERROR);
            $invalid = clone $row;
            $invalid->evidence_snapshot = Crypt::encryptString($plain);
            $invalid->evidence_snapshot_digest = hash('sha256', $plain);
            $reject($invalid);
        }
        // A matching encrypted digest cannot replace the original command witness.
        foreach ([
            ['value' => null],
            ['state' => 'withdrawn'],
            ['revision_id' => (string) Str::uuid()],
            ['value' => '1e3'],
        ] as $changes) {
            $payload = $original;
            $payload['selection_before_review']['candidates'][0] = array_replace(
                $payload['selection_before_review']['candidates'][0], $changes);
            $plain = json_encode($payload, JSON_THROW_ON_ERROR);
            $invalid = clone $row;
            $invalid->evidence_snapshot = Crypt::encryptString($plain);
            $invalid->evidence_snapshot_digest = hash('sha256', $plain);
            $reject($invalid);
        }
        // Keep the selected projection coherent with the candidate mutation so
        // that scope/policy validation cannot be replaced by identity comparison.
        foreach ([
            ['metric' => 'quote'],
            ['currency' => 'CAD'],
            ['unit' => 'money'],
            ['provenance' => 'provider'],
            ['rank' => 99],
            ['qualified' => true],
            ['verified_at' => '2054-02-02T10:11:12.123456+00:00'],
            ['version' => 0],
            ['source_id' => 'invalid-source'],
            ['stream_id' => 'invalid-stream'],
            ['effective_on' => '2054-02-03', 'age_days' => 1],
            ['effective_on' => '2054-02-30'],
            ['known_at' => '2054-02-02T10:11:12.123457+00:00'],
            ['known_at' => '2054-02-02 10:11:12.123456'],
            ['known_at' => '2054-02-02 10:11:12+16:00'],
            ['known_at' => '2054-02-02 10:11:12+00:60'],
            ['known_at' => '2054-02-30 10:11:12+00'],
            ['age_days' => 2],
            ['age_days' => '1'],
            ['freshness' => 'stale'],
        ] as $changes) {
            $payload = $original;
            $candidate = array_replace($payload['selection_before_review']['candidates'][0], $changes);
            $payload['selection_before_review']['candidates'][0] = $candidate;
            $payload['selection_before_review']['selected'] = $candidate;
            $plain = json_encode($payload, JSON_THROW_ON_ERROR);
            $invalid = clone $row;
            $invalid->evidence_snapshot = Crypt::encryptString($plain);
            $invalid->evidence_snapshot_digest = hash('sha256', $plain);
            $reject($invalid);
        }
        foreach ([
            ['fresh_first' => 'true'],
            ['max_age_days' => -1],
            ['manual_rank' => 101],
        ] as $changes) {
            $payload = $original;
            $payload['policy'] = array_replace($payload['policy'], $changes);
            $plain = json_encode($payload, JSON_THROW_ON_ERROR);
            $invalid = clone $row;
            $invalid->evidence_snapshot = Crypt::encryptString($plain);
            $invalid->evidence_snapshot_digest = hash('sha256', $plain);
            $reject($invalid);
        }
        $payload = $original;
        $payload['selection_before_review']['selected']['value'] = '999';
        $plain = json_encode($payload, JSON_THROW_ON_ERROR);
        $invalid = clone $row;
        $invalid->evidence_snapshot = Crypt::encryptString($plain);
        $invalid->evidence_snapshot_digest = hash('sha256', $plain);
        $reject($invalid);
        // Equivalent instants with explicit offsets must not be mistaken for future data.
        $payload = $original;
        $candidate = $payload['selection_before_review']['candidates'][0];
        $candidate['known_at'] = '2054-02-02T12:11:12.123456+02:00';
        $payload['selection_before_review']['candidates'][0] = $candidate;
        $payload['selection_before_review']['selected'] = $candidate;
        $plain = json_encode($payload, JSON_THROW_ON_ERROR);
        $equivalentClock = clone $row;
        $equivalentClock->evidence_snapshot = Crypt::encryptString($plain);
        $equivalentClock->evidence_snapshot_digest = hash('sha256', $plain);
        $this->assertSame($payload, $service->decode($equivalentClock, 'pin'));
        // Verify the exact Laravel encryption envelope at the existing plaintext limit.
        $maximum = Crypt::encryptString(str_repeat('x', 16000000));
        $this->assertSame(28444644, strlen($maximum));
        unset($maximum);
        $tooLarge = clone $row;
        $tooLarge->evidence_snapshot = str_repeat('x', 28444645);
        $reject($tooLarge);
        unset($tooLarge);

        // A projected oversized value is suppressed before crossing the DB boundary;
        // the original digest remains present and prevents a legacy-null downgrade.
        $columns = ['id', 'user_id', 'asset_id', 'metric', 'currency_key', 'policy_id', 'known_at',
            'payload_digest', 'evidence_snapshot_digest', 'revision_id', 'version', 'valid_from', 'valid_through'];
        $synthetic = DB::table('observation_selection_pins')->where('id', $pin)->select($columns)
            ->selectRaw("repeat('x', 28444645) AS evidence_snapshot");
        $projected = $service->boundedRow(DB::query()->fromSub($synthetic, 'bounded_fixture'), 'pin');
        $this->assertNull($projected->evidence_snapshot);
        $this->assertSame($row->evidence_snapshot_digest, $projected->evidence_snapshot_digest);
        $reject($projected);
        $this->assertSame($original, $service->decode($service->boundedRow(
            DB::table('observation_selection_pins')->where('id', $pin), 'pin'), 'pin'));

        // Valid encrypted JSON, matching digest, but exceeds the existing capture cap.
        $payload = $original;
        $payload['padding'] = str_repeat('x', 16000000);
        $plain = json_encode($payload, JSON_THROW_ON_ERROR);
        $oversized = clone $row;
        $oversized->evidence_snapshot = Crypt::encryptString($plain);
        $oversized->evidence_snapshot_digest = hash('sha256', $plain);
        unset($payload, $plain);
        $reject($oversized);
        $this->assertSame($original, $service->read($owner, 'pin', $pin)['snapshot']);
        $this->assertDatabaseCount('observation_selection_pins', 1);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    public function test_exact_decimal_acknowledgement_sql_guard_and_retained_replay_agree(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $registry = new ObservationRegistry();
        $review = new ObservationReview();
        $selector = new ObservationSelection();
        $evidence = new ObservationReviewEvidence();
        $this->travelTo(new DateTimeImmutable('2055-07-02T10:00:00Z'));
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'quantity', 3, 3, 7, true, 0,
            'Synthetic exact review policy')['id'];
        $source = (string) Str::uuid();
        $a = $registry->record($owner, $asset->id, $source, 'quantity', 'manual', null,
            '2055-07-01', '17', 0, 'Synthetic canonical quantity')['revision_id'];
        $b = $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null,
            '2055-07-01', '17', 0, 'Synthetic alternate quantity')['revision_id'];
        $row = (array) DB::table('observation_revisions')->where('id', $b)->first();
        $equivalent = (string) Str::uuid();
        DB::table('observation_revisions')->insert(array_replace($row, [
            'id' => $equivalent, 'version' => 2, 'exact_value' => '17.000',
            'payload_digest' => hash('sha256', json_encode(['17.000', 'recorded', 'Synthetic alternate quantity'], JSON_THROW_ON_ERROR)),
        ]));
        $this->travelTo(new DateTimeImmutable('2055-07-03T10:00:00Z'));
        $different = $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null,
            '2055-07-01', '17.000000000000000001', 0, 'Synthetic distinct quantity')['revision_id'];
        $historical = new DateTimeImmutable('2055-07-03T10:00:00Z');
        $read = fn (DateTimeImmutable $known) => $selector->select($owner, $asset->id, 'quantity', null,
            '2055-07-04', $known, $policy);
        $before = $read($historical);
        $this->assertSame($different, $before['selected']['revision_id']);
        $this->assertCount(2, $before['discrepancies']);
        $this->assertContains('17.000', array_column($before['candidates'], 'value'));
        $this->travelTo(new DateTimeImmutable('2055-07-04T10:00:00Z'));
        $known = new DateTimeImmutable('2055-07-04T10:00:00Z');
        try {
            $review->acknowledge($owner, $asset->id, 'quantity', null, $policy, $a, $equivalent,
                '2055-07-04', 'Synthetic equivalent pair');
            $this->fail('Equivalent decimal pair acknowledged.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('review', $error->errors());
        }
        $this->assertDatabaseCount('observation_discrepancy_reviews', 0);
        $ack = $review->acknowledge($owner, $asset->id, 'quantity', null, $policy, $different, $equivalent,
            '2055-07-04', 'Synthetic exact distinct pair');
        $this->assertFalse($ack['replayed']);
        $stored = DB::table('observation_discrepancy_reviews')->where('id', $ack['id'])->first();
        $retained = $evidence->decode($stored, 'discrepancy');
        foreach (['missing_pair', 'equal_value', 'wrong_winner', 'unexpected_same_instant'] as $mutation) {
            $payload = $retained;
            $selection = &$payload['selection_before_review'];
            if ($mutation === 'missing_pair') {
                $selection['discrepancies'] = [];
            } elseif ($mutation === 'equal_value') {
                foreach ($selection['candidates'] as &$candidate) {
                    if ($candidate['revision_id'] === $different) {
                        $candidate['value'] = '17';
                    }
                }
                unset($candidate);
            } elseif ($mutation === 'wrong_winner') {
                $selection['selected']['revision_id'] = $a;
            } else {
                $payload['same_instant_revision_ids'] = [$different];
            }
            unset($selection);
            $plain = json_encode($payload, JSON_THROW_ON_ERROR);
            $invalid = clone $stored;
            $invalid->evidence_snapshot = Crypt::encryptString($plain);
            $invalid->evidence_snapshot_digest = hash('sha256', $plain);
            try {
                $evidence->decode($invalid, 'discrepancy');
                $this->fail('Invalid original discrepancy witness accepted.');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey('evidence', $error->errors());
            }
        }
        // Preserve the command's own pair while corrupting the remaining conflict star.
        foreach (['omit_other', 'duplicate', 'reorder', 'foreign_endpoint', 'ack_without_id',
            'id_without_ack', 'invalid_ack_id', 'duplicate_ack_id', 'non_boolean_ack'] as $mutation) {
            $payload = $retained;
            $conflicts = &$payload['selection_before_review']['discrepancies'];
            if ($mutation === 'omit_other') {
                $conflicts = array_values(array_filter($conflicts,
                    fn (array $conflict): bool => $conflict['other_revision_id'] === $equivalent));
            } elseif ($mutation === 'duplicate') {
                $conflicts[] = $conflicts[0];
            } elseif ($mutation === 'reorder') {
                $conflicts = array_reverse($conflicts);
            } elseif ($mutation === 'foreign_endpoint') {
                foreach ($conflicts as &$conflict) {
                    if ($conflict['other_revision_id'] !== $equivalent) {
                        $conflict['other_revision_id'] = (string) Str::uuid();
                    }
                }
                unset($conflict);
            } elseif ($mutation === 'ack_without_id') {
                $conflicts[0]['acknowledged'] = true;
            } elseif ($mutation === 'id_without_ack') {
                $conflicts[0]['acknowledgement_id'] = (string) Str::uuid();
            } elseif ($mutation === 'invalid_ack_id') {
                $conflicts[0]['acknowledged'] = true;
                $conflicts[0]['acknowledgement_id'] = 'invalid';
            } elseif ($mutation === 'duplicate_ack_id') {
                $id = (string) Str::uuid();
                foreach ($conflicts as &$conflict) {
                    $conflict['acknowledged'] = true;
                    $conflict['acknowledgement_id'] = $id;
                }
                unset($conflict);
            } else {
                $conflicts[0]['acknowledged'] = 0;
            }
            unset($conflicts);
            $plain = json_encode($payload, JSON_THROW_ON_ERROR);
            $invalid = clone $stored;
            $invalid->evidence_snapshot = Crypt::encryptString($plain);
            $invalid->evidence_snapshot_digest = hash('sha256', $plain);
            try {
                $evidence->decode($invalid, 'discrepancy');
                $this->fail('Invalid retained conflict star accepted.');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey('evidence', $error->errors());
            }
        }
        // Preserve the winner and conflict correspondence, but reverse tied candidates.
        $payload = $retained;
        $selection = &$payload['selection_before_review'];
        $this->assertCount(3, $selection['candidates']);
        [$selection['candidates'][1], $selection['candidates'][2]] =
            [$selection['candidates'][2], $selection['candidates'][1]];
        $selection['discrepancies'] = array_reverse($selection['discrepancies']);
        unset($selection);
        $plain = json_encode($payload, JSON_THROW_ON_ERROR);
        $invalid = clone $stored;
        $invalid->evidence_snapshot = Crypt::encryptString($plain);
        $invalid->evidence_snapshot_digest = hash('sha256', $plain);
        try {
            $evidence->decode($invalid, 'discrepancy');
            $this->fail('Invalid retained candidate ordering accepted.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('evidence', $error->errors());
        }
        $this->assertSame($retained, $evidence->decode($stored, 'discrepancy'));
        $pair = [$a, $equivalent];
        sort($pair, SORT_STRING);
        // Keep all other SQL guards satisfied; equal numeric values must fail the pair guard.
        $this->rejectSql(fn () => DB::table('observation_discrepancy_reviews')->insert(array_replace((array) $stored, [
            'id' => (string) Str::uuid(), 'revision_a' => $pair[0], 'revision_b' => $pair[1],
            'evidence_snapshot' => null, 'evidence_snapshot_digest' => null,
        ])));
        $original = $evidence->read($owner, 'discrepancy', $ack['id']);
        $this->assertSame('captured', $original['status']);
        $this->assertFalse($original['qualified']);
        $this->assertFalse($original['posting_authority']);
        $this->assertContains('17.000', array_column($original['snapshot']['selection_before_review']['candidates'], 'value'));
        $this->assertCount(2, $original['snapshot']['selection_before_review']['discrepancies']);
        $this->assertSame($before, $read($historical));
        $after = $read($known);
        foreach ($after['discrepancies'] as $conflict) {
            $this->assertSame($conflict['other_revision_id'] === $equivalent ? $ack['id'] : null, $conflict['acknowledgement_id']);
        }
        $this->travelTo(new DateTimeImmutable('2055-07-05T10:00:00Z'));
        $registry->record($owner, $asset->id, $source, 'quantity', 'manual', null,
            '2055-07-01', '19', 1, 'Synthetic later correction');
        $replay = $review->acknowledge($owner, $asset->id, 'quantity', null, $policy, $equivalent, $different,
            '2055-07-04', 'Synthetic exact distinct pair');
        $this->assertSame(['id' => $ack['id'], 'replayed' => true], $replay);
        try {
            $review->acknowledge($owner, $asset->id, 'quantity', null, $policy, $equivalent, $different,
                '2055-07-04', 'Synthetic changed reason');
            $this->fail('Conflicting replay accepted.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('review', $error->errors());
        }
        $this->assertSame($original, $evidence->read($owner, 'discrepancy', $ack['id']));
        $this->assertSame($after, $read($known));
        $this->assertDatabaseCount('observation_discrepancy_reviews', 1);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    public function test_retained_prior_pin_and_same_instant_witness_preserve_original_scope(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $registry = new ObservationRegistry();
        $review = new ObservationReview();
        $service = new ObservationReviewEvidence();
        $this->travelTo(new DateTimeImmutable('2058-03-01T10:00:00Z'));
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'quantity', 5, 2, 30, true, 0,
            'Synthetic witness policy')['id'];
        $older = $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'estimate', null,
            '2058-02-28', '23', 0, 'Synthetic earlier observation')['revision_id'];
        $this->travelTo(new DateTimeImmutable('2058-03-02T10:00:00Z'));
        $current = $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null,
            '2058-03-01', '29', 0, 'Synthetic current observation')['revision_id'];
        $laterEffective = $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null,
            '2058-03-05', '31', 0, 'Synthetic later effective observation')['revision_id'];
        $first = $review->pin($owner, $asset->id, 'quantity', null, $policy, $older,
            '2058-03-02', '2058-03-08', 0, 'Synthetic original override')['id'];
        $second = $review->pin($owner, $asset->id, 'quantity', null, $policy, $current,
            '2058-03-02', '2058-03-08', 1, 'Synthetic replacement override')['id'];
        $row = DB::table('observation_selection_pins')->where('id', $second)->first();
        $original = $service->decode($row, 'pin');
        $this->assertSame($first, $original['selection_before_review']['pin']['id']);
        $this->assertSame($older, $original['selection_before_review']['selected']['revision_id']);
        $expected = [$current, $laterEffective];
        sort($expected, SORT_STRING);
        $this->assertSame($expected, $original['same_instant_revision_ids']);
        $this->assertNotContains($laterEffective, array_column($original['selection_before_review']['candidates'], 'revision_id'));
        $reject = function (array $payload) use ($row, $service): void {
            $plain = json_encode($payload, JSON_THROW_ON_ERROR);
            $invalid = clone $row;
            $invalid->evidence_snapshot = Crypt::encryptString($plain);
            $invalid->evidence_snapshot_digest = hash('sha256', $plain);
            try {
                $service->decode($invalid, 'pin');
                $this->fail('Invalid retained prior pin or same-instant witness accepted.');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey('evidence', $error->errors());
            }
        };
        foreach ([
            ['id' => 'invalid'], ['id' => $second], ['version' => 0], ['version' => 2],
            ['version' => '1'], ['valid_from' => '2058-02-30'],
            ['valid_from' => '2058-03-03'], ['valid_through' => '2058-03-01'],
            ['valid_from' => '2058-02-27'],
        ] as $changes) {
            $payload = $original;
            $payload['selection_before_review']['pin'] = array_replace(
                $payload['selection_before_review']['pin'], $changes);
            $reject($payload);
        }
        $wrongInstant = [$current, $laterEffective, $older];
        sort($wrongInstant, SORT_STRING);
        foreach ([[$laterEffective], $wrongInstant, array_reverse($expected)] as $ids) {
            $payload = $original;
            $payload['same_instant_revision_ids'] = $ids;
            $reject($payload);
        }
        $this->assertSame($original, $service->read($owner, 'pin', $second)['snapshot']);
        $this->assertTrue($review->pin($owner, $asset->id, 'quantity', null, $policy, $current,
            '2058-03-02', '2058-03-08', 1, 'Synthetic replacement override')['replayed']);
        $this->assertDatabaseCount('observation_selection_pins', 2);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    public function test_capture_rejects_encrypted_envelope_over_bound_before_persisting_review(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $this->travelTo(new DateTimeImmutable('2057-02-02T10:00:00Z'));
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'quantity', 3, 1, 7, true, 0,
            'Synthetic capture policy')['id'];
        $revision = (new ObservationRegistry())->record($owner, $asset->id, (string) Str::uuid(), 'quantity',
            'manual', null, '2057-02-01', '17', 0, 'Synthetic capture observation')['revision_id'];
        // Model envelope drift at the encryption boundary, not a real key or cipher change.
        Crypt::shouldReceive('encryptString')->once()->andReturn(str_repeat('x', 28444645));
        try {
            (new ObservationReview())->pin($owner, $asset->id, 'quantity', null, $policy, $revision,
                '2057-02-02', '2057-02-08', 0, 'Synthetic capture pin');
            $this->fail('Oversized encrypted review captured.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('evidence', $error->errors());
        }
        $this->assertDatabaseCount('observation_selection_pins', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }
}
