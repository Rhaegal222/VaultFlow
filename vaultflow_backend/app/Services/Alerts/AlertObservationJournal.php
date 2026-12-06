<?php

declare(strict_types=1);

namespace App\Services\Alerts;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;

/**
 * Internal technical receipt / held-outbox candidate. No delivery or resolution.
 * All inputs come from a trusted server caller, never an HTTP request.
 */
final class AlertObservationJournal
{
    public function record(User $owner, string $observationId, string $ruleId, int $ruleRevision,
        array $comparison, bool $prepareHeld): array
    {
        $ownerId = $owner->getKey();
        $status = $comparison['evidence_status'] ?? null;
        $matches = $comparison['matches'] ?? null;
        if (! is_int($ownerId) || $ownerId < 1 || ! $this->uuid($observationId) || ! $this->uuid($ruleId)
            || $ruleRevision < 1 || ($comparison['contract'] ?? null) !== 'monthly_actual_alert_comparison_v1'
            || ! array_key_exists('matches', $comparison)
            || ($comparison['posting_authority'] ?? null) !== false
            || ($comparison['notification_authority'] ?? null) !== false
            || ($comparison['resolution_authority'] ?? null) !== false
            || ! (($status === 'known' && is_bool($matches))
                || (in_array($status, ['unknown', 'stale', 'error'], true) && $matches === null))
            || ($prepareHeld && ($status !== 'known' || $matches !== true))) {
            throw new InvalidArgumentException('Invalid internal alert observation.');
        }

        $db = DB::connection();
        if ($db->getDriverName() !== 'pgsql' || $owner->getConnection() !== $db
            || (new User())->getConnection() !== $db) {
            throw new LogicException('Alert receipt requires the owning PostgreSQL connection.');
        }

        return $db->transaction(function () use ($db, $ownerId, $observationId, $ruleId, $ruleRevision,
            $status, $matches, $prepareHeld): array {
            User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            $key = ['user_id' => $ownerId, 'observation_id' => $observationId];
            $row = $db->table('alert_observation_receipts')->where($key)->lockForUpdate()->first();
            if ($row === null) {
                $db->table('alert_observation_receipts')->insert($key + [
                    'rule_id' => $ruleId, 'rule_revision' => $ruleRevision,
                    'evidence_status' => $status, 'matches' => $matches,
                    'held_requested' => $prepareHeld, 'recorded_at' => now(),
                ]);
                if ($prepareHeld) {
                    $db->table('alert_held_outbox')->insert($key + [
                        'event_id' => (string) Str::uuid(), 'recorded_at' => now(),
                    ]);
                }
            } elseif ($row->rule_id !== $ruleId || (int) $row->rule_revision !== $ruleRevision
                || $row->evidence_status !== $status || $row->matches !== $matches
                || $row->held_requested !== $prepareHeld) {
                throw new LogicException('Alert observation identity conflicts with recorded receipt.');
            }

            $event = $db->table('alert_held_outbox')->where($key)->value('event_id');
            if ($prepareHeld !== ($event !== null)) {
                throw new LogicException('Alert observation receipt is inconsistent.');
            }

            return ['contract' => 'alert_observation_receipt_v1', 'observation_id' => $observationId,
                'held_event_id' => $event, 'posting_authority' => false,
                'notification_authority' => false, 'resolution_authority' => false];
        });
    }

    private function uuid(string $id): bool
    {
        return preg_match('/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/D', $id) === 1;
    }
}
