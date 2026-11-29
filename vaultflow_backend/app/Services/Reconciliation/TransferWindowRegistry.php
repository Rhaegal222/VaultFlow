<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Owner-scoped configuration, distinct from the version of the matching algorithm. */
final class TransferWindowRegistry
{
    public const DEFAULT_DAYS = 3;

    public function current(User $owner): array
    {
        $row = DB::table('transfer_window_versions')->where('user_id', $owner->getKey())->orderByDesc('version')->first();
        return ['id' => $row?->id, 'version' => $row === null ? 0 : (int) $row->version,
            'window_days' => $row === null ? self::DEFAULT_DAYS : (int) $row->window_days,
            'known_at' => $row?->known_at];
    }

    public function record(User $owner, int $days, int $expectedVersion, string $reason): array
    {
        if ($days < 0 || $days > TransferMatchingPolicy::MAX_WINDOW_DAYS || $expectedVersion < 0
            || $expectedVersion >= 2147483647 || trim($reason) === '' || mb_strlen($reason) > 1000) {
            $this->fail();
        }
        $reason = trim($reason);
        $digest = hash('sha256', json_encode([$days, $reason], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($owner, $days, $expectedVersion, $reason, $digest): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $rows = DB::table('transfer_window_versions')->where('user_id', $owner->getKey());
            $version = $expectedVersion + 1;
            $prior = (clone $rows)->where('version', $version)->first();
            if ($prior !== null) {
                if (! hash_equals($prior->payload_digest, $digest)) {
                    $this->fail();
                }
                return ['id' => $prior->id, 'version' => $version, 'window_days' => $days, 'replayed' => true];
            }
            if ((int) (clone $rows)->max('version') !== $expectedVersion) {
                $this->fail();
            }
            $id = (string) Str::uuid();
            DB::table('transfer_window_versions')->insert([
                'id' => $id, 'user_id' => $owner->getKey(), 'version' => $version, 'window_days' => $days,
                'payload_digest' => $digest, 'encrypted_reason' => Crypt::encryptString($reason),
                'known_at' => now()->format('Y-m-d H:i:s.uP'),
            ]);

            return ['id' => $id, 'version' => $version, 'window_days' => $days, 'replayed' => false];
        }, 3);
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['transfer_window' => 'A valid owned transfer window and consistent revision are required.']);
    }
}
