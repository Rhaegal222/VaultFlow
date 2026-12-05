<?php

declare(strict_types=1);

namespace App\Services\Alerts;

use App\Models\User;
use App\Services\Auth\CurrentDeviceSessionVerifier;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

/**
 * Internal candidate only. No public endpoint, device registration, recipient
 * lookup or permission to send. Consent never substitutes for current evidence.
 */
final readonly class AlertNotificationConsentJournal
{
    public function __construct(private CurrentDeviceSessionVerifier $sessions) {}

    public function record(User $owner, #[\SensitiveParameter] string $bearer, string $scope, bool $optedIn): array
    {
        if (! in_array($scope, ['owner', 'device'], true)) {
            throw new InvalidArgumentException('Invalid notification consent scope.');
        }
        $db = DB::connection();
        if ($db->getDriverName() !== 'pgsql' || $owner->getConnection() !== $db
            || (new User())->getConnection() !== $db) {
            throw new LogicException('Notification consent requires owning PostgreSQL connection.');
        }
        // Verify again under the same owner lock used by family rotation and
        // recovery. The device is derived from the verified token, never input.
        return $db->transaction(function () use ($db, $owner, $bearer, $scope, $optedIn): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $session = $this->sessions->verify($owner, $bearer, 'access');
            $key = ['user_id' => $session->ownerId];
            $table = 'alert_owner_notification_consents';
            if ($scope === 'device') {
                $table = 'alert_device_notification_consents';
                $key['session_id'] = $session->sessionId;
            }

            $previous = $db->table($table)->where($key)->orderByDesc('revision')->first();
            if ($previous === null || $previous->opted_in !== $optedIn) {
                $revision = $previous === null ? 1 : (int) $previous->revision + 1;
                $db->table($table)->insert($key + ['revision' => $revision,
                    'opted_in' => $optedIn, 'recorded_at' => now()]);
            }
            return $this->snapshotLocked($session->ownerId, $session->sessionId, $session->generation);
        });
    }

    public function snapshot(User $owner, #[\SensitiveParameter] string $bearer): array
    {
        $db = DB::connection();
        if ($db->getDriverName() !== 'pgsql' || $owner->getConnection() !== $db
            || (new User())->getConnection() !== $db) {
            throw new LogicException('Notification consent requires owning PostgreSQL connection.');
        }
        return $db->transaction(function () use ($owner, $bearer): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $session = $this->sessions->verify($owner, $bearer, 'access');
            return $this->snapshotLocked($session->ownerId, $session->sessionId, $session->generation);
        });
    }

    private function snapshotLocked(int $ownerId, string $sessionId, int $generation): array
    {
        $owner = DB::table('alert_owner_notification_consents')->where('user_id', $ownerId)
            ->orderByDesc('revision')->first();
        $device = DB::table('alert_device_notification_consents')->where('user_id', $ownerId)
            ->where('session_id', $sessionId)->orderByDesc('revision')->first();
        return ['contract' => 'alert_notification_consent_snapshot_v1', 'owner_id' => $ownerId,
            'session_id' => $sessionId, 'generation' => $generation,
            'owner_revision' => $owner === null ? null : (int) $owner->revision,
            'device_revision' => $device === null ? null : (int) $device->revision,
            'owner_opted_in' => $owner !== null && $owner->opted_in === true,
            'device_opted_in' => $device !== null && $device->opted_in === true,
            'notification_authority' => false];
    }
}
