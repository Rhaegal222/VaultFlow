<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Historical intent only; neither an activation grant nor a posting command. */
final class StatementRevisionActivationIntent
{
    public function record(User $owner, string $commandId, string $importId, string $extractionId,
        string $reviewId, int $revision, string $graphFingerprint, string $accountingStateDigest,
        array $dispositions): array
    {
        foreach ([$commandId, $importId, $extractionId, $reviewId] as $id) {
            if (! Str::isUuid($id) || strtolower($id) !== $id) {
                $this->fail();
            }
        }
        foreach ([$graphFingerprint, $accountingStateDigest] as $digest) {
            if (! preg_match('/^[0-9a-f]{64}$/D', $digest)) {
                $this->fail();
            }
        }
        if ($revision < 1 || count($dispositions) > 10000 || ! array_is_list($dispositions)) {
            $this->fail();
        }
        $normalized = [];
        foreach ($dispositions as $row) {
            if (! is_array($row) || count($row) !== 3 || ! is_string($row['row_id'] ?? null)
                || ! Str::isUuid($row['row_id']) || strtolower($row['row_id']) !== $row['row_id']
                || isset($normalized[$row['row_id']])
                || ! in_array($row['code'] ?? null, ['new_event', 'non_posting_evidence',
                    'retired_unconsumed', 'corrected_consumed'], true)
                || ! is_string($row['reason'] ?? null) || trim($row['reason']) === ''
                || mb_strlen($row['reason']) > 1000) {
                $this->fail();
            }
            $normalized[$row['row_id']] = ['row_id' => $row['row_id'], 'code' => $row['code'],
                'reason' => trim($row['reason'])];
        }
        ksort($normalized, SORT_STRING);
        $request = ['version' => 1, 'current_import_id' => $importId, 'extraction_id' => $extractionId,
            'review_id' => $reviewId, 'revision' => $revision, 'graph_fingerprint' => $graphFingerprint,
            'accounting_state_digest' => $accountingStateDigest, 'dispositions' => array_values($normalized)];
        $plainRequest = json_encode($request, JSON_THROW_ON_ERROR);
        if (strlen($plainRequest) > 4000000) {
            $this->fail();
        }
        $digest = hash('sha256', $plainRequest);

        // A missing historical command must not take the owner lock before
        // documents, especially inside an ambient transaction where released
        // savepoints retain row locks. Existing commands stay replay-only.
        if (DB::table('statement_revision_activation_intents')->where('user_id', $owner->getKey())
            ->where('command_id', $commandId)->exists()) {
            return DB::transaction(function () use ($owner, $commandId, $digest) {
                User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
                $replay = $this->replay($owner, $commandId, $digest);
                if ($replay === null) {
                    $this->fail();
                }
                return $replay;
            }, 3);
        }
        // A concurrent first insert is rechecked under document/owner locks.

        return (new StatementRevisionReview())->withVerifiedConsumptionScope(
            $owner, $importId, $extractionId, $graphFingerprint,
            function (array $scope) use ($owner, $commandId, $importId, $reviewId, $revision, $request, $digest) {
                $prior = $this->replay($owner, $commandId, $digest);
                if ($prior !== null) {
                    return $prior;
                }
                if ($scope['review_id'] !== $reviewId || $scope['current_revision'] !== $revision) {
                    $this->fail();
                }
                // Validate the exact unmatched partition against authenticated review evidence.
                $review = DB::table('statement_revision_reviews')->where('id', $reviewId)
                    ->where('user_id', $owner->getKey())->where('current_import_id', $importId)->first();
                if ($review === null) {
                    $this->fail();
                }
                $plain = Crypt::decryptString($review->encrypted_evidence);
                if (! hash_equals($review->payload_digest, hash('sha256', $plain))) {
                    $this->fail();
                }
                $mapping = json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
                $expected = [];
                foreach ($mapping['mapping'] as $row => $target) {
                    if ($target === null) {
                        $expected[$row] = ['new_event', 'non_posting_evidence'];
                    }
                }
                foreach ($mapping['retired'] as $row) {
                    $expected[$row] = ['retired_unconsumed', 'corrected_consumed'];
                }
                foreach ($request['dispositions'] as $row) {
                    if (! isset($expected[$row['row_id']])
                        || ! in_array($row['code'], $expected[$row['row_id']], true)) {
                        $this->fail();
                    }
                    unset($expected[$row['row_id']]);
                }
                if ($expected !== []) {
                    $this->fail();
                }

                $id = (string) Str::uuid();
                $payload = json_encode(['id' => $id, 'user_id' => (int) $owner->getKey(),
                    'command_id' => $commandId, 'request' => $request], JSON_THROW_ON_ERROR);
                DB::table('statement_revision_activation_intents')->insert([
                    'id' => $id, 'user_id' => $owner->getKey(), 'command_id' => $commandId,
                    'current_import_id' => $importId, 'review_id' => $reviewId, 'recorded_at' => now(),
                    'request_digest' => $digest, 'evidence_digest' => hash('sha256', $payload),
                    'encrypted_evidence' => Crypt::encryptString($payload),
                ]);
                return $this->result($id, false);
            }
        );
    }

    private function replay(User $owner, string $commandId, string $digest): ?array
    {
        $row = DB::table('statement_revision_activation_intents')->where('user_id', $owner->getKey())
            ->where('command_id', $commandId)->first();
        if ($row === null) {
            return null;
        }
        $plain = Crypt::decryptString($row->encrypted_evidence);
        $payload = json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
        if (! hash_equals($row->evidence_digest, hash('sha256', $plain))
            || ! hash_equals($row->request_digest, $digest)
            || ($payload['id'] ?? null) !== $row->id
            || ($payload['user_id'] ?? null) !== (int) $owner->getKey()
            || ($payload['command_id'] ?? null) !== $commandId
            || ($payload['request']['current_import_id'] ?? null) !== $row->current_import_id
            || ($payload['request']['review_id'] ?? null) !== $row->review_id
            || ! hash_equals($digest, hash('sha256', json_encode($payload['request'] ?? null, JSON_THROW_ON_ERROR)))) {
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
