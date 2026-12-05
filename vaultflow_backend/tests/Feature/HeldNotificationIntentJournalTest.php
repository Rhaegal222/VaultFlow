<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Alerts\AlertIncidentJournal;
use App\Services\Alerts\AlertNotificationConsentJournal;
use App\Services\Alerts\HeldNotificationIntentJournal;
use App\Services\Auth\DeviceSessionService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use LogicException;
use Tests\TestCase;

final class HeldNotificationIntentJournalTest extends TestCase
{
    use RefreshDatabase;

    private function device(User $owner): array
    {
        $pair = app(DeviceSessionService::class)->issue($owner, 'Synthetic intent device');
        $owner->withAccessToken(PersonalAccessToken::findToken($pair['access_token']));
        return $pair;
    }

    private function consent(User $owner, array $pair): void
    {
        $journal = app(AlertNotificationConsentJournal::class);
        $journal->record($owner, $pair['access_token'], 'owner', true);
        $journal->record($owner, $pair['access_token'], 'device', true);
    }

    private function rule(User $owner): array
    {
        return ['owner_id' => $owner->id, 'metric' => 'savings_minor', 'month' => '2024-02',
            'period' => ['start' => '2024-02-01', 'end' => '2024-02-29'],
            'currency' => 'EUR', 'scale' => 2, 'required_asset_ids' => [(string) Str::uuid()],
            'threshold_minor' => '0', 'operator' => 'gte'];
    }

    private function observation(User $owner, array $rule, string $ruleId, string $value): array
    {
        $evidence = $rule + ['contract' => 'scoped_monthly_actual_alert_evidence_v1', 'status' => 'known',
            'value_minor' => $value, 'scope_is_owner_wide' => false, 'posting_authority' => false,
            'notification_authority' => false, 'blockers' => [], 'attestations' => [
                ['asset_id' => $rule['required_asset_ids'][0], 'current_validity' => 'current',
                    'attestation_id' => 'synthetic-attestation', 'attestation_digest' => str_repeat('a', 64)]]];
        return app(AlertIncidentJournal::class)->recordLocked($owner, (string) Str::uuid(), $ruleId, 1, $rule, $evidence, true);
    }

    public function test_replay_is_stable_and_opt_out_then_opt_in_cannot_restore_intent(): void
    {
        $owner = User::factory()->create();
        $pair = $this->device($owner);
        $this->consent($owner, $pair);
        $event = $this->observation($owner, $this->rule($owner), (string) Str::uuid(), '0')['held_event_id'];
        $journal = app(HeldNotificationIntentJournal::class);
        $intent = $journal->prepareLocked($owner, $pair['access_token'], $event);
        self::assertSame('held_pending_evidence', $intent['status']);
        self::assertFalse($intent['notification_authority']);
        self::assertSame($intent, $journal->prepareLocked($owner, $pair['access_token'], $event));
        $consents = app(AlertNotificationConsentJournal::class);
        $consents->record($owner, $pair['access_token'], 'device', false);
        self::assertSame('suppressed', $journal->inspect($owner, $intent['intent_id'])['status']);
        $consents->record($owner, $pair['access_token'], 'device', true);
        self::assertSame('suppressed', $journal->inspect($owner, $intent['intent_id'])['status']);
        try {
            $journal->prepareLocked($owner, $pair['access_token'], $event);
            self::fail('Obsolete consent rebound.');
        } catch (LogicException) {
            $this->assertDatabaseCount('alert_held_delivery_intents', 1);
        }
    }

    public function test_foreign_owner_rotation_and_resolution_suppress_held_intents(): void
    {
        $owner = User::factory()->create();
        $pair = $this->device($owner);
        $this->consent($owner, $pair);
        $rule = $this->rule($owner);
        $ruleId = (string) Str::uuid();
        $journal = app(HeldNotificationIntentJournal::class);
        $intent = $journal->prepareLocked($owner, $pair['access_token'],
            $this->observation($owner, $rule, $ruleId, '0')['held_event_id']);
        $other = User::factory()->create();
        self::assertSame(['contract' => 'held_notification_intent_v1', 'intent_id' => null,
            'status' => 'unavailable', 'notification_authority' => false], $journal->inspect($other, $intent['intent_id']));
        $this->observation($owner, $rule, $ruleId, '-1');
        self::assertSame('suppressed', $journal->inspect($owner, $intent['intent_id'])['status']);
        $next = $journal->prepareLocked($owner, $pair['access_token'],
            $this->observation($owner, $this->rule($owner), (string) Str::uuid(), '0')['held_event_id']);
        app(DeviceSessionService::class)->rotate($owner->withAccessToken(PersonalAccessToken::findToken($pair['refresh_token'])));
        self::assertSame('suppressed', $journal->inspect($owner, $next['intent_id'])['status']);
    }

    public function test_database_rejects_late_consent_and_revision_deletion(): void
    {
        $owner = User::factory()->create();
        $pair = $this->device($owner);
        $event = $this->observation($owner, $this->rule($owner), (string) Str::uuid(), '0')['held_event_id'];
        $this->consent($owner, $pair);
        try {
            app(HeldNotificationIntentJournal::class)->prepareLocked($owner, $pair['access_token'], $event);
            self::fail('Retroactive consent admitted.');
        } catch (QueryException $error) {
            self::assertSame('23514', (string) $error->getCode());
        }
        try {
            DB::transaction(fn () => DB::table('alert_owner_notification_consents')->where('user_id', $owner->id)->delete());
            self::fail('Consent history deleted.');
        } catch (QueryException $error) {
            self::assertSame('23514', (string) $error->getCode());
        }
        $this->assertDatabaseCount('alert_held_delivery_intents', 0);
        $this->assertDatabaseCount('alert_owner_notification_consents', 1);
    }

    public function test_resolution_and_outbox_history_cannot_be_deleted_to_restore_eligibility(): void
    {
        $owner = User::factory()->create();
        $pair = $this->device($owner);
        $this->consent($owner, $pair);
        $rule = $this->rule($owner);
        $ruleId = (string) Str::uuid();
        $journal = app(HeldNotificationIntentJournal::class);
        $event = $this->observation($owner, $rule, $ruleId, '0')['held_event_id'];
        $intent = $journal->prepareLocked($owner, $pair['access_token'], $event);
        $this->observation($owner, $rule, $ruleId, '-1');
        self::assertSame('suppressed', $journal->inspect($owner, $intent['intent_id'])['status']);

        // The second event deliberately has no associated intent: its FK
        // alone cannot establish the append-only outbox guarantee.
        $unboundEvent = $this->observation($owner, $rule, (string) Str::uuid(), '0')['held_event_id'];
        foreach ([
            DB::table('alert_incident_evaluations')->where('user_id', $owner->id)
                ->where('rule_id', $ruleId)->where('transition', 'resolved'),
            DB::table('alert_held_outbox')->where('user_id', $owner->id)->where('event_id', $unboundEvent),
        ] as $query) {
            self::assertSame(1, $query->count());
            try {
                DB::transaction(fn () => $query->delete());
                self::fail('Alert history deleted.');
            } catch (QueryException $error) {
                self::assertSame('23514', (string) $error->getCode());
            }
            self::assertSame(1, $query->count());
        }
        self::assertSame('suppressed', $journal->inspect($owner, $intent['intent_id'])['status']);
        self::assertFalse($journal->inspect($owner, $intent['intent_id'])['notification_authority']);
    }

    public function test_event_binding_rejects_reconsent_before_first_preparation(): void
    {
        $owner = User::factory()->create();
        $pair = $this->device($owner);
        $this->consent($owner, $pair);
        $event = $this->observation($owner, $this->rule($owner), (string) Str::uuid(), '0')['held_event_id'];
        $consents = app(AlertNotificationConsentJournal::class);
        $consents->record($owner, $pair['access_token'], 'owner', false);
        $consents->record($owner, $pair['access_token'], 'owner', true);

        try {
            app(HeldNotificationIntentJournal::class)->prepareLocked($owner, $pair['access_token'], $event);
            self::fail('Changed consent revision bound to an earlier event.');
        } catch (QueryException $error) {
            self::assertSame('23514', (string) $error->getCode());
        }
        $this->assertDatabaseCount('alert_held_delivery_intents', 0);
        $fresh = $this->observation($owner, $this->rule($owner), (string) Str::uuid(), '0')['held_event_id'];
        self::assertSame('held_pending_evidence',
            app(HeldNotificationIntentJournal::class)->prepareLocked($owner, $pair['access_token'], $fresh)['status']);
    }

    public function test_event_binding_rejects_rotation_before_first_preparation(): void
    {
        $owner = User::factory()->create();
        $pair = $this->device($owner);
        $this->consent($owner, $pair);
        $event = $this->observation($owner, $this->rule($owner), (string) Str::uuid(), '0')['held_event_id'];
        $next = app(DeviceSessionService::class)->rotate($owner->withAccessToken(PersonalAccessToken::findToken($pair['refresh_token'])));
        $owner->withAccessToken(PersonalAccessToken::findToken($next['access_token']));

        try {
            app(HeldNotificationIntentJournal::class)->prepareLocked($owner, $next['access_token'], $event);
            self::fail('New generation bound to an earlier event.');
        } catch (QueryException $error) {
            self::assertSame('23514', (string) $error->getCode());
        }
        $this->assertDatabaseCount('alert_held_delivery_intents', 0);
        $fresh = $this->observation($owner, $this->rule($owner), (string) Str::uuid(), '0')['held_event_id'];
        self::assertSame('held_pending_evidence',
            app(HeldNotificationIntentJournal::class)->prepareLocked($owner, $next['access_token'], $fresh)['status']);
    }
}
