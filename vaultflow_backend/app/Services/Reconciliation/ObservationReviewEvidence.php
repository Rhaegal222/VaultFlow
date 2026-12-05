<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\User;
use DateTimeImmutable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Original pre-command selection, not a reconstruction from today's registry. */
final class ObservationReviewEvidence
{
    private const MAX_SNAPSHOT_BYTES = 16000000;

    // Laravel 13.44.1 encryptString, AES-256-CBC: full 16-byte padding block,
    // inner base64, 126-byte JSON envelope (24-byte IV, 64-byte MAC, empty tag),
    // outer base64. No serialized PHP value or escaped slashes.
    private const MAX_ENCRYPTED_SNAPSHOT_BYTES = 28444644;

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
        $encrypted = Crypt::encryptString($payload);
        if (strlen($encrypted) > self::MAX_ENCRYPTED_SNAPSHOT_BYTES) {
            $this->fail();
        }

        return ['evidence_snapshot' => $encrypted,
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
        $row = $this->boundedRow(DB::table($table)->where('user_id', $owner->getKey())->where('id', $id), $kind);
        abort_if($row === null, 404);
        $snapshot = $this->decode($row, $kind);
        return ['id' => $id, 'kind' => $kind, 'basis' => 'original_review_evidence',
            'status' => $snapshot === null ? 'not_captured' : 'captured',
            'snapshot' => $snapshot, 'qualified' => false, 'posting_authority' => false];
    }

    /** Project only bounded ciphertext across the database/application boundary. */
    public function boundedRow(Builder $query, string $kind): ?object
    {
        $columns = ['id', 'user_id', 'asset_id', 'metric', 'currency_key', 'policy_id',
            'known_at', 'payload_digest', 'evidence_snapshot_digest'];
        $columns = array_merge($columns, match ($kind) {
            'pin' => ['revision_id', 'version', 'valid_from', 'valid_through'],
            'discrepancy' => ['revision_a', 'revision_b', 'effective_cutoff'],
            default => throw new \InvalidArgumentException('Invalid observation review kind.'),
        });

        // Keep the digest even when the ciphertext is over the bound. A non-null
        // digest with null ciphertext is invalid, not a legacy missing snapshot.
        return $query->select($columns)->selectRaw(
            'CASE WHEN octet_length(evidence_snapshot) <= ? THEN evidence_snapshot ELSE NULL END AS evidence_snapshot',
            [self::MAX_ENCRYPTED_SNAPSHOT_BYTES]
        )->first();
    }

    public function decode(object $row, string $kind): ?array
    {
        if ($row->evidence_snapshot === null && $row->evidence_snapshot_digest === null) {
            return null;
        }
        if (! is_string($row->evidence_snapshot) || strlen($row->evidence_snapshot) > self::MAX_ENCRYPTED_SNAPSHOT_BYTES) {
            $this->fail();
        }
        try {
            $plain = Crypt::decryptString($row->evidence_snapshot);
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
        $this->validateRevisionIds($payload['same_instant_revision_ids']);
        if (! array_is_list($selection['candidates'])) {
            $this->fail();
        }
        $candidateIds = [];
        foreach ($selection['candidates'] as $candidate) {
            if (! is_array($candidate)) {
                $this->fail();
            }
            $candidateIds[] = $candidate['revision_id'] ?? null;
        }
        $this->validateRevisionIds($candidateIds);
        $known = new DateTimeImmutable($row->known_at);
        $cutoff = $selection['knowledge_cutoff'] ?? null;
        $parsed = is_string($cutoff) && ! str_contains($cutoff, "\0") ? DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i:s.uP', $cutoff) : false;
        if ($parsed === false || $parsed->format('Y-m-d\\TH:i:s.uP') !== $cutoff || $parsed != $known) {
            $this->fail();
        }
        // A retained review must contain the evidence that made its own command admissible.
        // Never reconstruct this proof from today's observations.
        $this->validateSelectionScope($scope, $payload['policy'], $selection);
        $this->validateCandidateClocksAndOrder($selection, $payload['policy'], $known);
        $this->validateRetainedPin($selection, $kind, $command, $row->id);
        if ($kind === 'pin') {
            $this->validateSameInstantWitness($selection, $command, $payload['same_instant_revision_ids'], $known);
        }
        $this->validateReviewWitness($kind, $command, $selection, $payload['same_instant_revision_ids']);
        return $payload;
    }

    private function validateSelectionScope(array $scope, mixed $policy, array $selection): void
    {
        if (! is_array($policy) || ! is_int($policy['version'] ?? null)
            || $policy['version'] < 1 || $policy['version'] > 2147483647
            || ! is_bool($policy['fresh_first'] ?? null)
            || ! is_int($policy['max_age_days'] ?? null) || $policy['max_age_days'] < 0 || $policy['max_age_days'] > 36500
            || ($selection['basis'] ?? null) !== 'declared_source_preferences'
            || ! array_key_exists('selected', $selection) || ! array_key_exists('pin', $selection)) {
            $this->fail();
        }
        foreach (['manual_rank', 'estimate_rank'] as $key) {
            if (! is_int($policy[$key] ?? null) || $policy[$key] < 0 || $policy[$key] > 100) {
                $this->fail();
            }
        }
        $metric = $scope['metric'];
        $currency = $scope['currency_key'] === '---' ? null : $scope['currency_key'];
        $sources = $streams = $ids = [];
        foreach ($selection['candidates'] as $candidate) {
            if (($candidate['metric'] ?? null) !== $metric
                || ! array_key_exists('currency', $candidate) || $candidate['currency'] !== $currency
                || ($candidate['unit'] ?? null) !== ($metric === 'quantity' ? 'units' : 'money')
                || ! in_array($candidate['provenance'] ?? null, ['manual', 'estimate'], true)
                || ($candidate['rank'] ?? null) !== $policy[$candidate['provenance'].'_rank']
                || ($candidate['qualified'] ?? null) !== false
                || ! array_key_exists('verified_at', $candidate) || $candidate['verified_at'] !== null
                || ! is_int($candidate['version'] ?? null) || $candidate['version'] < 1 || $candidate['version'] > 2147483647
                || (($candidate['state'] ?? null) === 'withdrawn' && $candidate['version'] < 2)) {
                $this->fail();
            }
            $sources[] = $candidate['source_id'] ?? null;
            $streams[] = $candidate['stream_id'] ?? null;
            $ids[$candidate['revision_id']] = $candidate;
        }
        $this->validateRevisionIds($sources);
        $this->validateRevisionIds($streams);
        $selected = $selection['selected'];
        if (($selected === null && $ids !== []) || ($selected !== null
            && (! is_array($selected) || ! is_string($selected['revision_id'] ?? null)
                || ($ids[$selected['revision_id']] ?? null) !== $selected))
            || ($selection['status'] ?? null) !== (($selected['value'] ?? null) === null ? 'unknown' : 'selected')) {
            $this->fail();
        }
        $pin = $selection['pin'];
        if ($pin !== null && (! is_array($pin) || ($pin['revision_id'] ?? null) !== ($selected['revision_id'] ?? null)
            || ($selected['value'] ?? null) === null)) {
            $this->fail();
        }
        if ($pin === null && $selected !== ($selection['candidates'][0] ?? null)) {
            $this->fail();
        }
    }

    /** Reproduce the producer's calendar, knowledge and ranking rules in linear time. */
    private function validateCandidateClocksAndOrder(array $selection, array $policy, DateTimeImmutable $known): void
    {
        $asOf = $this->snapshotDate($selection['effective_cutoff']);
        $previous = null;
        $previousKnown = null;
        foreach ($selection['candidates'] as $candidate) {
            $effective = $this->snapshotDate($candidate['effective_on'] ?? null);
            $recorded = $this->snapshotInstant($candidate['known_at'] ?? null);
            $age = $effective->diff($asOf)->days;
            if ($effective > $asOf || $recorded > $known || ($candidate['age_days'] ?? null) !== $age
                || ($candidate['freshness'] ?? null) !== ($age <= $policy['max_age_days'] ? 'fresh' : 'stale')) {
                $this->fail();
            }
            if ($previous !== null) {
                $order = $policy['fresh_first'] && $previous['freshness'] !== $candidate['freshness']
                    ? ($previous['freshness'] === 'fresh' ? -1 : 1)
                    : (($candidate['rank'] <=> $previous['rank'])
                        ?: strcmp($candidate['effective_on'], $previous['effective_on'])
                        ?: ($recorded <=> $previousKnown)
                        ?: strcmp($previous['revision_id'], $candidate['revision_id']));
                if ($order > 0) {
                    $this->fail();
                }
            }
            $previous = $candidate;
            $previousKnown = $recorded;
        }
    }

    private function snapshotDate(mixed $value): DateTimeImmutable
    {
        if (! is_string($value)) {
            $this->fail();
        }
        try {
            return \App\Data\Reconciliation\DateRange::date($value);
        } catch (\InvalidArgumentException|\ValueError) {
            $this->fail();
        }
    }

    private function snapshotInstant(mixed $value): DateTimeImmutable
    {
        // Accept PostgreSQL timestamptz text with optional microseconds and explicit offset.
        if (! is_string($value) || ! preg_match('/^([0-9]{4}-[0-9]{2}-[0-9]{2})[ T]([0-9]{2}):([0-9]{2}):([0-9]{2})(?:[.][0-9]{1,6})?(?:Z|[+-]([0-9]{2})(?::([0-9]{2}))?)$/D', $value, $parts)
            || (int) $parts[2] > 23 || (int) $parts[3] > 59 || (int) $parts[4] > 59
            || (int) ($parts[5] ?? 0) > 15 || (int) ($parts[6] ?? 0) > 59) {
            $this->fail();
        }
        $this->snapshotDate($parts[1]);
        try {
            return new DateTimeImmutable($value);
        } catch (\Exception) {
            $this->fail();
        }
    }

    /** Validate captured override metadata, without authenticating a prior command from today's registry. */
    private function validateRetainedPin(array $selection, string $kind, array $command, string $reviewId): void
    {
        $pin = $selection['pin'];
        if ($pin === null) {
            return;
        }
        $this->validateRevisionIds([$pin['id'] ?? null]);
        if (! is_int($pin['version'] ?? null) || $pin['version'] < 1 || $pin['version'] > 2147483647
            || ($kind === 'pin' && ($pin['id'] === $reviewId || $pin['version'] >= $command['version']))) {
            $this->fail();
        }
        $from = $this->snapshotDate($pin['valid_from'] ?? null);
        $through = $this->snapshotDate($pin['valid_through'] ?? null);
        $asOf = $this->snapshotDate($selection['effective_cutoff']);
        if ($from > $through || $asOf < $from || $asOf > $through
            || $this->snapshotDate($selection['selected']['effective_on']) > $from) {
            $this->fail();
        }
    }

    /** All visible same-instant candidates must occur; other retained IDs may be historical or later-effective. */
    private function validateSameInstantWitness(array $selection, array $command, array $ids, DateTimeImmutable $known): void
    {
        $from = $this->snapshotDate($command['valid_from']);
        $through = $this->snapshotDate($command['valid_through']);
        if ($from > $through || $command['version'] < 1 || $command['version'] > 2147483647) {
            $this->fail();
        }
        $seen = [];
        $previous = null;
        foreach ($ids as $id) {
            if ($previous !== null && strcmp($previous, $id) >= 0) {
                $this->fail();
            }
            $seen[$id] = true;
            $previous = $id;
        }
        foreach ($selection['candidates'] as $candidate) {
            if (isset($seen[$candidate['revision_id']]) !== ($this->snapshotInstant($candidate['known_at']) == $known)) {
                $this->fail();
            }
        }
        // Do not infer the completeness or authenticity of non-candidate IDs.
    }

    private function validateReviewWitness(string $kind, array $command, array $selection, array $sameInstant): void
    {
        $byId = [];
        foreach ($selection['candidates'] as $candidate) {
            if (! array_key_exists('value', $candidate)
                || ($candidate['value'] !== null && (! is_string($candidate['value'])
                    || ! preg_match('/^-?(0|[1-9][0-9]{0,29})([.][0-9]{1,18})?$/D', $candidate['value'])))
                || ! in_array($candidate['state'] ?? null, ['recorded', 'withdrawn'], true)
                || ($candidate['state'] === 'withdrawn' && $candidate['value'] !== null)) {
                $this->fail();
            }
            $byId[$candidate['revision_id']] = $candidate;
        }
        $this->validateDiscrepancies($selection);
        if ($kind === 'pin') {
            if (($byId[$command['revision_id']]['value'] ?? null) === null) {
                $this->fail();
            }
            return;
        }
        if ($kind !== 'discrepancy' || $sameInstant !== []
            || ! is_array($selection['discrepancies'] ?? null) || ! array_is_list($selection['discrepancies'])
            || count($selection['discrepancies']) > 9999) {
            $this->fail();
        }
        $a = $byId[$command['revision_a']] ?? null;
        $b = $byId[$command['revision_b']] ?? null;
        if (($a['value'] ?? null) === null || ($b['value'] ?? null) === null
            || ($a['effective_on'] ?? null) !== ($b['effective_on'] ?? null)
            || ($a['rank'] ?? null) !== ($b['rank'] ?? null)
            || bccomp($a['value'], $b['value'], 18) === 0) {
            $this->fail();
        }
        $winner = $selection['selected']['revision_id'] ?? null;
        if ($winner !== $command['revision_a'] && $winner !== $command['revision_b']) {
            $this->fail();
        }
        $other = $winner === $command['revision_a'] ? $command['revision_b'] : $command['revision_a'];
        foreach ($selection['discrepancies'] as $conflict) {
            if (is_array($conflict) && ($conflict['selected_revision_id'] ?? null) === $winner
                && ($conflict['other_revision_id'] ?? null) === $other) {
                return;
            }
        }
        $this->fail();
    }

    /** Reproduce the complete ordered conflict star from retained candidates only. */
    private function validateDiscrepancies(array $selection): void
    {
        $conflicts = $selection['discrepancies'] ?? null;
        if (! is_array($conflicts) || ! array_is_list($conflicts) || count($conflicts) > 9999) {
            $this->fail();
        }
        $selected = $selection['selected'];
        $index = 0;
        $acknowledgements = [];
        if ($selected !== null && $selected['value'] !== null) {
            foreach ($selection['candidates'] as $candidate) {
                if ($candidate['revision_id'] === $selected['revision_id']
                    || $candidate['rank'] !== $selected['rank']
                    || ($candidate['effective_on'] ?? null) !== ($selected['effective_on'] ?? null)
                    || $candidate['value'] === null
                    || bccomp($candidate['value'], $selected['value'], 18) === 0) {
                    continue;
                }
                $conflict = $conflicts[$index++] ?? null;
                if (! is_array($conflict)
                    || ($conflict['selected_revision_id'] ?? null) !== $selected['revision_id']
                    || ($conflict['other_revision_id'] ?? null) !== $candidate['revision_id']
                    || ! array_key_exists('acknowledgement_id', $conflict)
                    || ! is_bool($conflict['acknowledged'] ?? null)
                    || $conflict['acknowledged'] !== ($conflict['acknowledgement_id'] !== null)) {
                    $this->fail();
                }
                if ($conflict['acknowledged']) {
                    $acknowledgements[] = $conflict['acknowledgement_id'];
                }
            }
        }
        if ($index !== count($conflicts)) {
            $this->fail();
        }
        // Identity shape and uniqueness only: not independent proof of acknowledgement.
        $this->validateRevisionIds($acknowledgements);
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

    /** IDs are canonical PostgreSQL UUID text, including non-versioned legacy UUIDs. */
    private function validateRevisionIds(array $ids): void
    {
        if (! array_is_list($ids)) {
            $this->fail();
        }
        $seen = [];
        foreach ($ids as $id) {
            if (! is_string($id) || ! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D', $id)
                || isset($seen[$id])) {
                $this->fail();
            }
            $seen[$id] = true;
        }
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['evidence' => 'Consistent original observation review evidence is required.']);
    }
}
