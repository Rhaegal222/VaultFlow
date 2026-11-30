<?php

declare(strict_types=1);

namespace App\Services\Alerts;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;

/** Internal held-only preparation and inspection. No sending authority. */
final readonly class HeldNotificationIntentJournal
{
    public function __construct(private AlertNotificationConsentJournal $consents) {}

    public function prepareLocked(User $owner, #[\SensitiveParameter] string $bearer, string $eventId): array
    {
        $db = DB::connection();
        if ($db->getDriverName() !== 'pgsql' || $db->transactionLevel() < 1
            || ! $db->getPdo()->inTransaction() || $owner->getConnection() !== $db
            || (new User())->getConnection() !== $db || ! Str::isUuid($eventId)) {
            throw new LogicException('Held intent requires the originating PostgreSQL transaction.');
        }
        return $db->transaction(function () use ($db, $owner, $bearer, $eventId): array {
            $consent = $this->consents->snapshot($owner, $bearer);
            if (! $consent['owner_opted_in'] || ! $consent['device_opted_in']) {
                throw new LogicException('Held notification intent is unavailable.');
            }
            $key = ['user_id' => $consent['owner_id'], 'event_id' => $eventId,
                'session_id' => $consent['session_id']];
            $row = $db->table('alert_held_delivery_intents')->where($key)->first();
            if ($row !== null) {
                if ((int) $row->generation !== $consent['generation']
                    || (int) $row->owner_revision !== $consent['owner_revision']
                    || (int) $row->device_revision !== $consent['device_revision']) {
                    throw new LogicException('Held notification intent is unavailable.');
                }
                return $this->result($row->id, $this->statusLocked($row));
            }
            // No retroactive attachment to committed events. PostgreSQL also
            // checks current scope, revisions, pre-event opt-in and incident state.
            $event = $db->table('alert_held_outbox')->where('user_id', $consent['owner_id'])
                ->where('event_id', $eventId)->whereRaw('origin_transaction = pg_current_xact_id()::text')->first();
            if ($event === null) {
                throw new LogicException('Held notification intent is unavailable.');
            }
            $id = (string) Str::uuid();
            $db->table('alert_held_delivery_intents')->insert($key + ['id' => $id,
                'generation' => $consent['generation'], 'owner_revision' => $consent['owner_revision'],
                'device_revision' => $consent['device_revision'], 'recorded_at' => now()]);
            return $this->result($id, 'held_pending_evidence');
        });
    }

    /** Server-owned inspection only; no payload, recipient or durable grant. */
    public function inspect(User $owner, string $intentId): array
    {
        $db = DB::connection();
        if ($db->getDriverName() !== 'pgsql' || $owner->getConnection() !== $db
            || (new User())->getConnection() !== $db || ! Str::isUuid($intentId)) {
            throw new InvalidArgumentException('Invalid held intent inspection.');
        }
        return $db->transaction(function () use ($db, $owner, $intentId): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $row = $db->table('alert_held_delivery_intents')->where('user_id', $owner->getKey())
                ->where('id', $intentId)->first();
            return $row === null ? $this->result(null, 'unavailable') : $this->result($row->id, $this->statusLocked($row));
        });
    }

    private function statusLocked(object $row): string
    {
        // Old events have no captured binding. Never promote them implicitly.
        $bound = DB::table('alert_held_outbox')->where('user_id', $row->user_id)
            ->where('event_id', $row->event_id)
            ->whereRaw("consent_binding -> CAST(? AS text) = jsonb_build_object('generation', CAST(? AS bigint), 'owner_revision', CAST(? AS bigint), 'device_revision', CAST(? AS bigint))",
                [$row->session_id, $row->generation, $row->owner_revision, $row->device_revision])->exists();
        if (! $bound) {
            return 'suppressed';
        }
        $family = DB::table('device_sessions')->where('id', $row->session_id)->where('user_id', $row->user_id)->first();
        $owner = DB::table('alert_owner_notification_consents')->where('user_id', $row->user_id)->orderByDesc('revision')->first();
        $device = DB::table('alert_device_notification_consents')->where('user_id', $row->user_id)
            ->where('session_id', $row->session_id)->orderByDesc('revision')->first();
        if ($family === null || $family->revoked_at !== null || (int) $family->generation !== (int) $row->generation
            || CarbonImmutable::parse($family->expires_at) <= CarbonImmutable::now()
            || $owner === null || $owner->opted_in !== true || (int) $owner->revision !== (int) $row->owner_revision
            || $device === null || $device->opted_in !== true || (int) $device->revision !== (int) $row->device_revision) {
            return 'suppressed';
        }
        $incident = DB::table('alert_held_outbox as e')->join('alert_incident_evaluations as i', function ($join): void {
            $join->on('i.user_id', '=', 'e.user_id')->on('i.observation_id', '=', 'e.observation_id');
        })->where('e.event_id', $row->event_id)->where('e.user_id', $row->user_id)->where('i.transition', 'opened')
            ->first(['i.rule_id', 'i.rule_revision', 'i.scope_digest']);
        if ($incident === null || DB::table('alert_incident_evaluations')->where('user_id', $row->user_id)
            ->where('rule_id', $incident->rule_id)->where('rule_revision', $incident->rule_revision)
            ->where('scope_digest', $incident->scope_digest)->where('transition', 'resolved')->exists()) {
            return 'suppressed';
        }

        // Even current consent cannot establish current canonical evidence.
        return 'held_pending_evidence';
    }

    private function result(?string $id, string $status): array
    {
        return ['contract' => 'held_notification_intent_v1', 'intent_id' => $id,
            'status' => $status, 'notification_authority' => false];
    }
}
