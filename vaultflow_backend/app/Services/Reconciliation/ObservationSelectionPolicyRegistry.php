<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\User;
use DateTimeImmutable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Explicit versioned preferences; no implicit evidence qualification or defaults. */
final class ObservationSelectionPolicyRegistry
{
    public function record(User $owner, string $metric, int $manualRank, int $estimateRank,
        int $maxAgeDays, bool $freshFirst, int $expectedVersion, string $reason): array
    {
        if (! in_array($metric, ['cash_balance', 'quantity', 'quote'], true)
            || $manualRank < 0 || $manualRank > 100 || $estimateRank < 0 || $estimateRank > 100
            || $maxAgeDays < 0 || $maxAgeDays > 36500 || $expectedVersion < 0 || $expectedVersion >= 2147483647
            || trim($reason) === '' || mb_strlen($reason) > 1000) {
            $this->fail();
        }
        $reason = trim($reason);
        $digest = hash('sha256', json_encode([$manualRank, $estimateRank, $maxAgeDays, $freshFirst, $reason], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($owner, $metric, $manualRank, $estimateRank, $maxAgeDays, $freshFirst, $expectedVersion, $reason, $digest): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $policies = DB::table('observation_selection_policies')->where('user_id', $owner->getKey())->where('metric', $metric);
            $version = $expectedVersion + 1;
            $prior = (clone $policies)->where('version', $version)->first();
            if ($prior !== null) {
                if (! hash_equals($prior->payload_digest, $digest)) {
                    $this->fail();
                }
                return ['id' => $prior->id, 'version' => $version, 'replayed' => true];
            }
            if ((int) (clone $policies)->max('version') !== $expectedVersion) {
                $this->fail();
            }
            $id = (string) Str::uuid();
            DB::table('observation_selection_policies')->insert([
                'id' => $id, 'user_id' => $owner->getKey(), 'metric' => $metric, 'version' => $version,
                'manual_rank' => $manualRank, 'estimate_rank' => $estimateRank, 'max_age_days' => $maxAgeDays,
                'fresh_first' => $freshFirst, 'known_at' => now()->format('Y-m-d H:i:s.uP'),
                'payload_digest' => $digest, 'encrypted_reason' => Crypt::encryptString($reason),
            ]);
            return ['id' => $id, 'version' => $version, 'replayed' => false];
        }, 3);
    }

    public function knownPolicy(User $owner, string $metric, string $id, DateTimeImmutable $knowledgeCutoff): object
    {
        if (! Str::isUuid($id)) {
            $this->fail();
        }
        $row = DB::table('observation_selection_policies')->where('user_id', $owner->getKey())
            ->where('metric', $metric)->where('id', $id)
            ->where('known_at', '<=', $knowledgeCutoff->format('Y-m-d H:i:s.uP'))->first();
        if ($row === null) {
            $this->fail();
        }
        return $row;
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['policy' => 'An explicit owned selection policy known at the cutoff is required.']);
    }
}
