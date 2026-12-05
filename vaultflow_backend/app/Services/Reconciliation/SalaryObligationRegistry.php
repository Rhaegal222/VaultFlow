<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\DateRange;
use App\Models\User;
use App\Services\Documents\ExactMoney;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Declared expectations only; neither verified payroll nor actual receipts. */
final class SalaryObligationRegistry
{
    public function declareEmployment(User $owner, string $employmentId, string $employerId): void
    {
        $employmentId = $this->uuid($employmentId);
        $employerId = $this->uuid($employerId);
        DB::transaction(function () use ($owner, $employmentId, $employerId): void {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $existing = DB::table('salary_employments')->where('id', $employmentId)->first();
            if ($existing !== null) {
                if ((int) $existing->user_id !== (int) $owner->getKey() || $existing->employer_id !== $employerId) {
                    $this->fail();
                }
                return;
            }
            DB::table('salary_employments')->insert(['id' => $employmentId, 'user_id' => $owner->getKey(),
                'employer_id' => $employerId, 'declared_at' => now()]);
        }, 3);
    }

    /** expectedVersion=0 creates the first revision; a replay must match the entire payload. */
    public function record(User $owner, string $employmentId, string $month, string $kind,
        ?int $expectedNetMinor, ?string $dueDate, string $effectiveOn, int $expectedVersion, string $reason): array
    {
        $employmentId = $this->uuid($employmentId);
        if (! preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $month)
            || ! in_array($kind, ['regular', 'thirteenth', 'fourteenth', 'adjustment'], true)
            || ($expectedNetMinor !== null && ($expectedNetMinor < 0 || $expectedNetMinor > ExactMoney::MAX_MINOR))
            || $expectedVersion < 0 || $expectedVersion >= 2147483647
            || trim($reason) === '' || mb_strlen($reason) > 1000) {
            $this->fail();
        }
        DateRange::date($effectiveOn);
        if ($dueDate !== null) {
            DateRange::date($dueDate);
        }
        $reason = trim($reason);
        $digest = hash('sha256', json_encode([$expectedNetMinor, $dueDate, $effectiveOn, $reason], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($owner, $employmentId, $month, $kind, $expectedNetMinor, $dueDate, $effectiveOn, $expectedVersion, $reason, $digest): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            if (! DB::table('salary_employments')->where('id', $employmentId)->where('user_id', $owner->getKey())->exists()) {
                $this->fail();
            }
            $key = ['user_id' => $owner->getKey(), 'employment_id' => $employmentId, 'competence_month' => $month.'-01', 'payment_kind' => $kind];
            $obligation = DB::table('salary_obligations')->where($key)->first();
            if ($obligation === null) {
                if ($expectedVersion !== 0) {
                    $this->fail();
                }
                $id = (string) Str::uuid();
                DB::table('salary_obligations')->insert(['id' => $id] + $key);
            } else {
                $id = $obligation->id;
            }
            $revisions = DB::table('salary_obligation_revisions')->where('salary_obligation_id', $id);
            $version = $expectedVersion + 1;
            $existing = (clone $revisions)->where('version', $version)->first();
            if ($existing !== null) {
                if (! hash_equals($existing->payload_digest, $digest)) {
                    $this->fail();
                }
                return ['obligation_id' => $id, 'revision_id' => $existing->id, 'version' => $version, 'replayed' => true];
            }
            if ((int) (clone $revisions)->max('version') !== $expectedVersion) {
                $this->fail();
            }
            $revisionId = (string) Str::uuid();
            DB::table('salary_obligation_revisions')->insert([
                'id' => $revisionId, 'salary_obligation_id' => $id, 'version' => $version,
                'expected_net_minor' => $expectedNetMinor, 'due_date' => $dueDate, 'effective_on' => $effectiveOn,
                'known_at' => now(), 'payload_digest' => $digest, 'encrypted_reason' => Crypt::encryptString($reason),
            ]);
            return ['obligation_id' => $id, 'revision_id' => $revisionId, 'version' => $version, 'replayed' => false];
        }, 3);
    }

    private function uuid(string $id): string
    {
        if (! Str::isUuid($id)) {
            $this->fail();
        }
        return strtolower($id);
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['salary' => 'A valid owned employment and consistent obligation version are required.']);
    }
}
