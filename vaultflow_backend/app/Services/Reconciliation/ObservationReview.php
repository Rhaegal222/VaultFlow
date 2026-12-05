<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\DateRange;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Review metadata only; cannot verify or alter an observation. */
final class ObservationReview
{
    public function pin(User $owner, string $assetId, string $metric, ?string $currency, string $policyId,
        string $revisionId, string $validFrom, string $validThrough, int $expectedVersion, string $reason): array
    {
        new DateRange($validFrom, $validThrough);
        $scope = $this->scope($owner, $assetId, $metric, $currency, $policyId);
        $revisionId = $this->uuid($revisionId);
        $reason = $this->reason($reason);
        if ($expectedVersion < 0 || $expectedVersion >= 2147483647) {
            $this->fail();
        }
        $digest = hash('sha256', json_encode([$revisionId, $validFrom, $validThrough, $reason], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($owner, $scope, $currency, $revisionId, $validFrom, $validThrough, $expectedVersion, $reason, $digest): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $pins = DB::table('observation_selection_pins')->where($scope);
            $version = $expectedVersion + 1;
            $prior = (new ObservationReviewEvidence())->boundedRow((clone $pins)->where('version', $version), 'pin');
            if ($prior !== null) {
                if (! hash_equals($prior->payload_digest, $digest)) {
                    $this->fail();
                }
                (new ObservationReviewEvidence())->decode($prior, 'pin');
                return ['id' => $prior->id, 'version' => $version, 'replayed' => true];
            }
            if ((int) (clone $pins)->max('version') !== $expectedVersion) {
                $this->fail();
            }
            $known = DateTimeImmutable::createFromInterface(now());
            $result = (new ObservationSelection())->select($owner, $scope['asset_id'], $scope['metric'], $currency, $validFrom, $known, $scope['policy_id']);
            $found = false;
            foreach ($result['candidates'] as $candidate) {
                if ($candidate['revision_id'] === $revisionId && $candidate['value'] !== null) {
                    $found = true;
                }
            }
            if (! $found) {
                $this->fail();
            }
            $id = (string) Str::uuid();
            $snapshot = (new ObservationReviewEvidence())->capture($owner, 'pin', $id, $scope,
                ['revision_id' => $revisionId, 'version' => $version, 'valid_from' => $validFrom, 'valid_through' => $validThrough],
                $digest, $result, $known);
            DB::table('observation_selection_pins')->insert($scope + [
                'id' => $id, 'revision_id' => $revisionId, 'version' => $version,
                'valid_from' => $validFrom, 'valid_through' => $validThrough,
                'known_at' => $known->format('Y-m-d H:i:s.uP'), 'payload_digest' => $digest, 'encrypted_reason' => Crypt::encryptString($reason),
            ] + $snapshot);
            return ['id' => $id, 'version' => $version, 'replayed' => false];
        }, 3);
    }

    public function acknowledge(User $owner, string $assetId, string $metric, ?string $currency, string $policyId,
        string $a, string $b, string $effectiveCutoff, string $reason): array
    {
        DateRange::date($effectiveCutoff);
        $scope = $this->scope($owner, $assetId, $metric, $currency, $policyId);
        [$a, $b] = $this->pair($a, $b);
        $reason = $this->reason($reason);
        $digest = hash('sha256', json_encode([$effectiveCutoff, $reason], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($owner, $scope, $currency, $a, $b, $effectiveCutoff, $reason, $digest): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $key = $scope + ['revision_a' => $a, 'revision_b' => $b];
            $prior = (new ObservationReviewEvidence())->boundedRow(DB::table('observation_discrepancy_reviews')->where($key), 'discrepancy');
            if ($prior !== null) {
                if (! hash_equals($prior->payload_digest, $digest)) {
                    $this->fail();
                }
                (new ObservationReviewEvidence())->decode($prior, 'discrepancy');
                return ['id' => $prior->id, 'replayed' => true];
            }
            $known = DateTimeImmutable::createFromInterface(now());
            $result = (new ObservationSelection())->select($owner, $scope['asset_id'], $scope['metric'], $currency, $effectiveCutoff, $known, $scope['policy_id']);
            $found = false;
            foreach ($result['discrepancies'] as $conflict) {
                if ($this->pair($conflict['selected_revision_id'], $conflict['other_revision_id']) === [$a, $b]) {
                    $found = true;
                    break;
                }
            }
            if (! $found) {
                $this->fail();
            }
            $id = (string) Str::uuid();
            $snapshot = (new ObservationReviewEvidence())->capture($owner, 'discrepancy', $id, $scope,
                ['revision_a' => $a, 'revision_b' => $b, 'effective_cutoff' => $effectiveCutoff], $digest, $result, $known);
            DB::table('observation_discrepancy_reviews')->insert($key + [
                'id' => $id, 'effective_cutoff' => $effectiveCutoff, 'known_at' => $known->format('Y-m-d H:i:s.uP'),
                'payload_digest' => $digest, 'encrypted_reason' => Crypt::encryptString($reason),
            ] + $snapshot);
            return ['id' => $id, 'replayed' => false];
        }, 3);
    }

    /** Internal selection helper; candidate list is from the authorized registry. */
    public function activePin(User $owner, string $assetId, string $metric, ?string $currency, string $policyId,
        string $effectiveCutoff, DateTimeImmutable $knowledgeCutoff, array $candidates): ?array
    {
        $scope = $this->scope($owner, $assetId, $metric, $currency, $policyId);
        $cutoff = $knowledgeCutoff->format('Y-m-d H:i:s.uP');
        $pin = (new ObservationReviewEvidence())->boundedRow(
            DB::table('observation_selection_pins')->where($scope)->where('known_at', '<=', $cutoff)->orderByDesc('version'), 'pin');
        if ($pin === null || $effectiveCutoff < $pin->valid_from || $effectiveCutoff > $pin->valid_through) {
            return null;
        }
        $evidence = new ObservationReviewEvidence();
        $original = $evidence->decode($pin, 'pin');
        if ($original !== null && array_diff(
            $evidence->sameInstantIds($scope, $effectiveCutoff, new DateTimeImmutable($pin->known_at)),
            $original['same_instant_revision_ids']
        ) !== []) {
            return null;
        }
        // Invalidate on any new in-scope revision, including withdrawal. This
        // is stricter than future qualified-evidence-specific expiry policy.
        $new = DB::table('observation_streams as s')->join('observation_revisions as r', 'r.stream_id', '=', 's.id')
            ->where('s.user_id', $owner->getKey())->where('s.asset_id', $scope['asset_id'])->where('s.metric', $metric)
            ->where('s.currency', $currency)->where('s.effective_on', '<=', $effectiveCutoff)
            ->where('r.known_at', '>', $pin->known_at)->where('r.known_at', '<=', $cutoff)->exists();
        if ($new) {
            return null;
        }
        foreach ($candidates as $candidate) {
            if ($candidate['revision_id'] === $pin->revision_id && $candidate['value'] !== null) {
                return ['id' => $pin->id, 'revision_id' => $pin->revision_id, 'version' => (int) $pin->version,
                    'valid_from' => $pin->valid_from, 'valid_through' => $pin->valid_through];
            }
        }
        return null;
    }

    public function markAcknowledged(User $owner, string $assetId, string $metric, ?string $currency, string $policyId,
        DateTimeImmutable $knowledgeCutoff, array $conflicts): array
    {
        if ($conflicts === []) {
            return [];
        }
        $scope = $this->scope($owner, $assetId, $metric, $currency, $policyId);
        // Selection produces a star of exact pairs around one selected revision.
        // Querying both endpoints from the union of IDs also retrieves unrelated
        // historical pairs between the other candidates, exhausting the row cap.
        if (count($conflicts) > 9999) {
            $this->fail();
        }
        $selected = $this->uuid($conflicts[0]['selected_revision_id']);
        $lower = $higher = [];
        foreach ($conflicts as $conflict) {
            if ($this->uuid($conflict['selected_revision_id']) !== $selected) {
                $this->fail();
            }
            [$a, $b] = $this->pair($selected, $conflict['other_revision_id']);
            if ($a === $selected) {
                $higher[$b] = $b;
            } else {
                $lower[$a] = $a;
            }
        }
        $rows = DB::table('observation_discrepancy_reviews')->where($scope)
            ->where(function ($query) use ($selected, $lower, $higher): void {
                $query->where(fn ($pair) => $pair->where('revision_a', $selected)->whereIn('revision_b', array_values($higher)))
                    ->orWhere(fn ($pair) => $pair->where('revision_b', $selected)->whereIn('revision_a', array_values($lower)));
            })
            ->where('known_at', '<=', $knowledgeCutoff->format('Y-m-d H:i:s.uP'))->limit(10001)->get(['id', 'revision_a', 'revision_b']);
        if ($rows->count() > 10000) {
            $this->fail();
        }
        $index = [];
        foreach ($rows as $row) {
            $index[$row->revision_a.'|'.$row->revision_b] = $row->id;
        }
        foreach ($conflicts as &$conflict) {
            [$a, $b] = $this->pair($conflict['selected_revision_id'], $conflict['other_revision_id']);
            $conflict['acknowledgement_id'] = $index[$a.'|'.$b] ?? null;
            $conflict['acknowledged'] = $conflict['acknowledgement_id'] !== null;
        }
        unset($conflict);
        return $conflicts;
    }

    private function scope(User $owner, string $assetId, string $metric, ?string $currency, string $policyId): array
    {
        if (! in_array($metric, ['cash_balance', 'quantity', 'quote'], true)
            || ($metric === 'quantity' ? $currency !== null : $currency === null || ! preg_match('/^[A-Z]{3}$/D', $currency))) {
            $this->fail();
        }
        return ['user_id' => $owner->getKey(), 'asset_id' => $this->uuid($assetId), 'metric' => $metric,
            'currency_key' => $currency ?? '---', 'policy_id' => $this->uuid($policyId)];
    }

    private function pair(string $a, string $b): array
    {
        $pair = [$this->uuid($a), $this->uuid($b)];
        if ($pair[0] === $pair[1]) {
            $this->fail();
        }
        sort($pair, SORT_STRING);
        return $pair;
    }

    private function uuid(string $id): string
    {
        if (! Str::isUuid($id)) {
            $this->fail();
        }
        return strtolower($id);
    }

    private function reason(string $reason): string
    {
        if (trim($reason) === '' || mb_strlen($reason) > 1000) {
            $this->fail();
        }
        return trim($reason);
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['review' => 'A valid owned observation review and consistent revision are required.']);
    }
}
