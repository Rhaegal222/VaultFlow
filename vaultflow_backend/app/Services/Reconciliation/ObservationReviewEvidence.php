<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\User;
use DateTimeImmutable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Original pre-command selection, not a reconstruction from today's registry. */
final class ObservationReviewEvidence
{
    private const MAX_SNAPSHOT_BYTES = 16000000;

    public function capture(User $owner, string $kind, string $id, array $scope, array $command, string $digest, array $selection, DateTimeImmutable $known): array
    {
        $policy = (new ObservationSelectionPolicyRegistry())->knownPolicy($owner, $scope['metric'], $scope['policy_id'], $known);
        $sameInstant = [];
        if ($kind === 'pin') {
            $sameInstant = $this->sameInstantIds($scope, $command['valid_through'], $known);
        }
        $payload = json_encode([
            'version' => 1, 'kind' => $kind, 'id' => $id, 'scope' => $scope,
            'command' => $command, 'command_digest' => $digest,
            'policy' => ['id' => $policy->id, 'version' => (int) $policy->version,
                'manual_rank' => (int) $policy->manual_rank, 'estimate_rank' => (int) $policy->estimate_rank,
                'max_age_days' => (int) $policy->max_age_days, 'fresh_first' => (bool) $policy->fresh_first],
            'selection_before_review' => $selection, 'same_instant_revision_ids' => $sameInstant,
        ], JSON_THROW_ON_ERROR);
        // Keep capture atomic and bounded even with large candidate scopes.
        if (strlen($payload) > self::MAX_SNAPSHOT_BYTES) {
            $this->fail();
        }
        return ['evidence_snapshot' => Crypt::encryptString($payload),
            'evidence_snapshot_digest' => hash('sha256', $payload)];
    }

    /** The snapshot is original evidence only; older records explicitly lack it. */
    public function read(User $owner, string $kind, string $id): array
    {
        $table = match ($kind) {
            'pin' => 'observation_selection_pins',
            'discrepancy' => 'observation_discrepancy_reviews',
            default => abort(404),
        };
        $row = DB::table($table)->where('user_id', $owner->getKey())->where('id', $id)->first();
        abort_if($row === null, 404);
        $snapshot = $this->decode($row, $kind);
        return ['id' => $id, 'kind' => $kind, 'basis' => 'original_review_evidence',
            'status' => $snapshot === null ? 'not_captured' : 'captured',
            'snapshot' => $snapshot, 'qualified' => false, 'posting_authority' => false];
    }

    public function decode(object $row, string $kind): ?array
    {
        if ($row->evidence_snapshot === null && $row->evidence_snapshot_digest === null) {
            return null;
        }
        try {
            $plain = Crypt::decryptString($row->evidence_snapshot ?? '');
            if (strlen($plain) > self::MAX_SNAPSHOT_BYTES) {
                $this->fail();
            }
            $payload = json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            $this->fail();
        }
        $scope = ['user_id' => (int) $row->user_id, 'asset_id' => $row->asset_id, 'metric' => $row->metric,
            'currency_key' => $row->currency_key, 'policy_id' => $row->policy_id];
        $command = $kind === 'pin'
            ? ['revision_id' => $row->revision_id, 'version' => (int) $row->version,
                'valid_from' => $row->valid_from, 'valid_through' => $row->valid_through]
            : ['revision_a' => $row->revision_a, 'revision_b' => $row->revision_b, 'effective_cutoff' => $row->effective_cutoff];
        $selection = $payload['selection_before_review'] ?? null;
        if (! hash_equals((string) $row->evidence_snapshot_digest, hash('sha256', $plain))
            || ($payload['version'] ?? null) !== 1 || ($payload['kind'] ?? null) !== $kind
            || ($payload['id'] ?? null) !== $row->id || ($payload['scope'] ?? null) !== $scope
            || ($payload['command'] ?? null) !== $command || ($payload['command_digest'] ?? null) !== $row->payload_digest
            || ($payload['policy']['id'] ?? null) !== $row->policy_id
            || ($selection['policy_id'] ?? null) !== $row->policy_id
            || ($selection['policy_version'] ?? null) !== ($payload['policy']['version'] ?? null)
            || ($selection['effective_cutoff'] ?? null) !== ($kind === 'pin' ? $row->valid_from : $row->effective_cutoff)
            || ($selection['qualified'] ?? null) !== false
            || ! is_array($selection['candidates'] ?? null) || count($selection['candidates']) > 10000
            || ! is_array($payload['same_instant_revision_ids'] ?? null)
            || count($payload['same_instant_revision_ids']) > 10000) {
            $this->fail();
        }
        $known = new DateTimeImmutable($row->known_at);
        $cutoff = $selection['knowledge_cutoff'] ?? null;
        $parsed = is_string($cutoff) && ! str_contains($cutoff, "\0") ? DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i:s.uP', $cutoff) : false;
        if ($parsed === false || $parsed->format('Y-m-d\\TH:i:s.uP') !== $cutoff || $parsed != $known) {
            $this->fail();
        }
        return $payload;
    }

    /** Only IDs at the exact same instant are needed to distinguish later writes. */
    public function sameInstantIds(array $scope, string $effectiveCutoff, DateTimeImmutable $known): array
    {
        $ids = DB::table('observation_streams as s')->join('observation_revisions as r', 'r.stream_id', '=', 's.id')
            ->where('s.user_id', $scope['user_id'])->where('s.asset_id', $scope['asset_id'])->where('s.metric', $scope['metric'])
            ->where('s.currency', $scope['currency_key'] === '---' ? null : $scope['currency_key'])
            ->where('s.effective_on', '<=', $effectiveCutoff)->where('r.known_at', $known->format('Y-m-d H:i:s.uP'))
            ->orderBy('r.id')->limit(10001)->pluck('r.id')->all();
        if (count($ids) > 10000) {
            $this->fail();
        }
        return $ids;
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['evidence' => 'Consistent original observation review evidence is required.']);
    }
}
