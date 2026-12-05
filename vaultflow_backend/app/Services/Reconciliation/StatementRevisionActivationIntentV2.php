<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** Internal immutable V2 intent recording only; no active identity projection. */
final class StatementRevisionActivationIntentV2
{
    public function record(User $owner, string $commandId, string $importId, string $extractionId,
        string $reviewId, int $revision, string $graphFingerprint, string $accountingStateDigestV1,
        string $correctionProofDigestV2, array $dispositions): array
    {
        [$request, $digest] = $this->prepareRequest($commandId, $importId, $extractionId, $reviewId,
            $revision, $graphFingerprint, $accountingStateDigestV1, $correctionProofDigestV2, $dispositions);

        // A missing historical command must not take the owner lock before
        // documents. In an ambient transaction a savepoint release retains
        // row locks until the outer commit. Probe without a lock first.
        // An existing command is immutable; only that replay-only path locks
        // the owner and rechecks the envelope, never acquiring documents later.
        if (DB::table('statement_revision_activation_intents')->where('user_id', $owner->getKey())
            ->where('command_id', $commandId)->exists()) {
            return DB::transaction(function () use ($owner, $commandId, $digest) {
                User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
                $prior = $this->replay($owner, $commandId, $digest);
                if ($prior === null) {
                    $this->fail();
                }
                return $prior;
            }, 3);
        }
        // A concurrent first insert after the probe is handled by the existing
        // replay check under the full document-first/owner lock boundary.

        return app(StatementRevisionReview::class)->withVerifiedConsumptionScope(
            $owner, $importId, $extractionId, $graphFingerprint,
            function (array $scope) use ($owner, $commandId, $request, $digest) {
                $prior = $this->replay($owner, $commandId, $digest);
                if ($prior !== null) {
                    return $prior;
                }
                $this->validateFreshLocked($owner, $scope, $request);

                return $this->persistValidatedIntent($owner, $commandId, $request, $digest);
            }
        );
    }

    /** Canonical command syntax and digest only; no database read or authority. */
    private function prepareRequest(string $commandId, string $importId, string $extractionId,
        string $reviewId, int $revision, string $graphFingerprint, string $accountingStateDigestV1,
        string $correctionProofDigestV2, array $dispositions): array
    {
        foreach ([$commandId, $importId, $extractionId, $reviewId] as $id) {
            if (! Str::isUuid($id) || strtolower($id) !== $id) {
                $this->fail();
            }
        }
        foreach ([$graphFingerprint, $accountingStateDigestV1, $correctionProofDigestV2] as $pin) {
            if (! preg_match('/^[0-9a-f]{64}$/D', $pin)) {
                $this->fail();
            }
        }
        if ($revision < 1) {
            $this->fail();
        }
        try {
            $normalized = StatementRevisionActivationProofV2::dispositions($dispositions);
        } catch (InvalidArgumentException) {
            $this->fail();
        }
        $request = ['version' => 2, 'current_import_id' => $importId, 'extraction_id' => $extractionId,
            'review_id' => $reviewId, 'revision' => $revision, 'graph_fingerprint' => $graphFingerprint,
            'accounting_state_digest_v1' => $accountingStateDigestV1,
            'correction_proof_digest_v2' => $correctionProofDigestV2, 'dispositions' => $normalized];
        $plainRequest = json_encode($request, JSON_THROW_ON_ERROR);
        if (strlen($plainRequest) > 4000000) {
            $this->fail();
        }
        return [$request, hash('sha256', $plainRequest)];
    }

    /** Fresh intent validation inside the existing retained document/owner scope. */
    private function validateFreshLocked(User $owner, array $scope, array $request): void
    {
        if (DB::transactionLevel() < 1 || ($scope['contract'] ?? null) !== 'held_revision_consumption_scope_v1'
            || ($scope['graph_basis'] ?? null) !== 'bounded_authenticated_historical_dependencies'
            || ($scope['activation_authority'] ?? null) !== false
            || ! array_key_exists('posting_consumption', $scope) || $scope['posting_consumption'] !== null
            || ($scope['current_import_id'] ?? null) !== $request['current_import_id']
            || ($scope['current_extraction_id'] ?? null) !== $request['extraction_id']
            || ($scope['review_id'] ?? null) !== $request['review_id']
            || ($scope['current_revision'] ?? null) !== $request['revision']
            || ($scope['graph_fingerprint'] ?? null) !== $request['graph_fingerprint']
            || ! is_string($scope['asset_id'] ?? null) || ! is_string($scope['scope_digest'] ?? null)) {
            $this->fail();
        }
        $this->validatePartition($owner, $request);
        // V2 has no affirmative nonposting receipt pin. Keep fresh
        // requests held even if a future validator is misconfigured.
        // Historical replay above remains byte-compatible.
        foreach ($request['dispositions'] as $entry) {
            if ($entry['code'] === 'non_posting_evidence') {
                $this->fail();
            }
        }

        // No caller-supplied callback or fallback to the V1 diagnostic.
        // Until P3 registers the actual validator, fresh V2 fails closed.
        if (! app()->bound(StatementRevisionActivationValidatorV2::class)) {
            $this->fail();
        }
        $facts = app(StatementRevisionActivationValidatorV2::class)->validateLocked($owner, $scope, $request);
        try {
            $proofDigest = StatementRevisionActivationProofV2::digest((int) $owner->getKey(),
                $scope['asset_id'], $request['current_import_id'], $request['extraction_id'],
                $request['revision'], $request['review_id'], $request['graph_fingerprint'], $scope['scope_digest'],
                $request['accounting_state_digest_v1'], $facts);
            StatementRevisionActivationProofV2::assertReferencedPairs($request['dispositions'], $facts);
        } catch (InvalidArgumentException) {
            $this->fail();
        }
        if (! hash_equals($request['correction_proof_digest_v2'], $proofDigest)) {
            $this->fail();
        }
    }

    /** Private final step only; never expose a prepared request as a write grant. */
    private function persistValidatedIntent(User $owner, string $commandId, array $request, string $digest): array
    {
        $id = (string) Str::uuid();
        $payload = json_encode(['id' => $id, 'user_id' => (int) $owner->getKey(),
            'command_id' => $commandId, 'request' => $request], JSON_THROW_ON_ERROR);
        DB::table('statement_revision_activation_intents')->insert([
            'id' => $id, 'user_id' => $owner->getKey(), 'command_id' => $commandId,
            'current_import_id' => $request['current_import_id'], 'review_id' => $request['review_id'],
            'recorded_at' => now(), 'request_digest' => $digest, 'evidence_digest' => hash('sha256', $payload),
            'encrypted_evidence' => Crypt::encryptString($payload),
        ]);
        return $this->result($id, false);
    }

    private function validatePartition(User $owner, array $request): void
    {
        $review = DB::table('statement_revision_reviews')->where('id', $request['review_id'])
            ->where('user_id', $owner->getKey())->where('current_import_id', $request['current_import_id'])->first();
        if ($review === null) {
            $this->fail();
        }
        $plain = Crypt::decryptString($review->encrypted_evidence);
        if (! hash_equals($review->payload_digest, hash('sha256', $plain))) {
            $this->fail();
        }
        $mapping = json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($mapping['mapping'] ?? null) || ! is_array($mapping['retired'] ?? null)) {
            $this->fail();
        }
        $expected = [];
        foreach ($mapping['mapping'] as $row => $target) {
            if ($target === null) {
                $expected[$row] = ['new_event', 'non_posting_evidence'];
            }
        }
        foreach ($mapping['retired'] as $row) {
            if (! is_string($row) || isset($expected[$row])) {
                $this->fail();
            }
            $expected[$row] = ['retired_unconsumed', 'corrected_consumed'];
        }
        foreach ($request['dispositions'] as $row) {
            if (! isset($expected[$row['row_id']]) || ! in_array($row['code'], $expected[$row['row_id']], true)) {
                $this->fail();
            }
            unset($expected[$row['row_id']]);
        }
        if ($expected !== []) {
            $this->fail();
        }
    }

    private function replay(User $owner, string $commandId, string $digest): ?array
    {
        $row = DB::table('statement_revision_activation_intents')->where('user_id', $owner->getKey())
            ->where('command_id', $commandId)->first();
        if ($row === null) {
            return null;
        }
        // Version conflict is rejected before decryption; exact replay still
        // authenticates the immutable envelope, owner and row bindings.
        if (! hash_equals($row->request_digest, $digest)) {
            $this->fail();
        }
        $plain = Crypt::decryptString($row->encrypted_evidence);
        $payload = json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
        if (! hash_equals($row->evidence_digest, hash('sha256', $plain))
            || ($payload['id'] ?? null) !== $row->id
            || ($payload['user_id'] ?? null) !== (int) $owner->getKey()
            || ($payload['command_id'] ?? null) !== $commandId
            || ($payload['request']['version'] ?? null) !== 2
            || ($payload['request']['current_import_id'] ?? null) !== $row->current_import_id
            || ($payload['request']['review_id'] ?? null) !== $row->review_id
            || ! hash_equals($digest, hash('sha256', json_encode($payload['request'], JSON_THROW_ON_ERROR)))) {
            $this->fail();
        }
        return $this->result($row->id, true);
    }

    private function result(string $id, bool $replayed): array
    {
        return ['id' => $id, 'replayed' => $replayed, 'status' => 'intent_recorded',
            'identity_promoted' => false, 'activation_authority' => false, 'posting_authority' => false];
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['revision_intent' => 'Invalid or conflicting revision activation intent.']);
    }
}
