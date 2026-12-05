<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Decision-time evidence, never a reconstruction from today's documents. */
final class TransferDecisionEvidence
{
    /** Called under the same document/owner locks and transaction as the decision. */
    public function capture(string $id, int $ownerId, string $kind, string $out, string $in, array $configuration, array $projection, array $legs, int $residual, ?string $classification, ?string $reviewDigest): array
    {
        $scope = [];
        foreach ($legs as $key => $leg) {
            $row = $projection['movements'][$key];
            $hashes = array_map(fn (string $ciphertext): string => hash('sha256', $ciphertext), $row['source_evidence']);
            ksort($hashes, SORT_STRING);
            $scope[$key] = [
                'account_id' => $leg->accountId, 'booking_date' => $leg->bookedOn,
                'amount_minor' => $leg->amount->minor, 'currency' => $row['currency'],
                'currency_scale' => $row['currency_scale'], 'eligible' => $leg->eligible,
                'source_ids' => $row['source_ids'], 'source_ciphertext_hashes' => $hashes,
            ];
        }
        ksort($scope, SORT_STRING);
        $imports = $projection['imports'];
        ksort($imports, SORT_STRING);
        $payload = json_encode([
            'version' => 1, 'decision_id' => $id, 'owner_id' => $ownerId,
            'kind' => $kind, 'outflow_id' => $out, 'inflow_id' => $in,
            'policy_version' => TransferMatchingPolicy::VERSION, 'configuration' => $configuration,
            'residual_minor' => $residual, 'residual_classification' => $classification,
            'review_digest' => $reviewDigest, 'imports' => $imports, 'scope' => $scope,
            'unresolved_import_ids' => $projection['unresolved_import_ids'],
        ], JSON_THROW_ON_ERROR);
        return ['evidence_snapshot' => Crypt::encryptString($payload),
            'evidence_snapshot_digest' => hash('sha256', $payload)];
    }

    /** Only an original captured snapshot can substantiate decision-time evidence. */
    public function forDecision(User $owner, string $id): array
    {
        return $this->read($owner, $id, null);
    }

    /** Internal verification under the same bounded historical scope and locks. */
    public function verifyHistoricalSources(User $owner, string $id, TransferSnapshotSourceIntegrity $integrity): array
    {
        return $this->read($owner, $id, $integrity);
    }

    private function read(User $owner, string $id, ?TransferSnapshotSourceIntegrity $integrity): array
    {
        $row = DB::table('staged_transfer_reconciliations')->where('user_id', $owner->getKey())->where('id', $id)->first();
        $rejected = $row === null;
        if ($rejected) {
            $row = DB::table('staged_transfer_rejections')->where('user_id', $owner->getKey())->where('id', $id)->first();
        }
        abort_if($row === null, 404);
        $base = ['id' => $id, 'basis' => 'decision_time_evidence', 'decided_at' => $row->decided_at,
            'posting_authority' => false, 'current_validity' => null];
        if ($row->evidence_snapshot === null && $row->evidence_snapshot_digest === null) {
            return $base + ['status' => 'not_captured', 'snapshot' => null];
        }
        try {
            $plain = Crypt::decryptString($row->evidence_snapshot ?? '');
            $payload = json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            $this->fail();
        }
        if (! hash_equals((string) $row->evidence_snapshot_digest, hash('sha256', $plain))
            || ($payload['version'] ?? null) !== 1 || ($payload['owner_id'] ?? null) !== (int) $owner->getKey()
            || ($payload['decision_id'] ?? null) !== $id
            || ($payload['kind'] ?? null) !== ($rejected ? 'rejected_candidate' : $row->decision_kind)
            || ($payload['outflow_id'] ?? null) !== $row->outflow_row_id
            || ($payload['inflow_id'] ?? null) !== $row->inflow_row_id
            || ($payload['policy_version'] ?? null) !== $row->policy_version
            || ($payload['configuration']['id'] ?? null) !== $row->transfer_window_id
            || ($payload['configuration']['window_days'] ?? null) !== (int) $row->window_days
            || ($payload['residual_minor'] ?? null) !== (int) $row->residual_minor
            || ($payload['residual_classification'] ?? null) !== ($rejected ? null : $row->residual_classification)
            || ($payload['review_digest'] ?? null) !== $row->review_digest
            || ! isset($payload['scope'][$row->outflow_row_id], $payload['scope'][$row->inflow_row_id])
            || ! is_array($payload['imports'] ?? null) || ($payload['unresolved_import_ids'] ?? null) !== []) {
            $this->fail();
        }
        if ($integrity !== null && ! $integrity->matches($payload)) {
            $this->fail();
        }
        // Expose the two historical legs and scope counts, not encrypted content or
        // hashes of unrelated source evidence. Do not query today's projection.
        $pair = [];
        foreach ([$row->outflow_row_id, $row->inflow_row_id] as $legId) {
            $leg = $payload['scope'][$legId];
            unset($leg['source_ciphertext_hashes']);
            $pair[$legId] = $leg;
        }
        return $base + ['status' => 'captured', 'snapshot' => [
            'kind' => $payload['kind'], 'policy_version' => $payload['policy_version'],
            'configuration' => $payload['configuration'], 'residual_minor' => $payload['residual_minor'],
            'residual_classification' => $payload['residual_classification'], 'legs' => $pair,
            'movement_count' => count($payload['scope']), 'import_count' => count($payload['imports']),
        ]];
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['evidence' => 'Consistent original transfer evidence is required.']);
    }
}
