<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Data\Auth\CurrentDeviceSession;
use App\Models\User;
use App\Services\Auth\CurrentDeviceSessionVerifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Internal review evidence only, not a financial confirmation or posting command. */
final class CaptureDraftReview
{
    public function __construct(
        private readonly CaptureDraftRegistry $drafts,
        private readonly CurrentDeviceSessionVerifier $sessions,
    ) {}

    public function review(User $owner, #[\SensitiveParameter] string $bearer, string $draftId,
        int $revision, string $expectedDigest, mixed $explicitReview): array
    {
        if ($explicitReview !== true) {
            $this->deny();
        }
        return $this->record($owner, $bearer, $draftId, $revision, $expectedDigest, 'reviewed');
    }

    public function revokeConsent(User $owner, #[\SensitiveParameter] string $bearer, string $draftId,
        int $revision, string $expectedDigest): array
    {
        return $this->record($owner, $bearer, $draftId, $revision, $expectedDigest, 'consent_revoked');
    }

    /**
     * Internal P3 boundary: caller must already own the outer journal transaction.
     * Snapshot is valid only under its current locks, never a transferable grant.
     * Does not post, consume consent, create a receipt, or start/commit a transaction.
     */
    public function lockForConfirmation(User $owner, #[\SensitiveParameter] string $bearer, string $draftId,
        int $revision, string $expectedDigest, mixed $explicitConfirmation): array
    {
        if (DB::transactionLevel() < 1 || $explicitConfirmation !== true
            || ! Str::isUuid($draftId) || strtolower($draftId) !== $draftId || $revision < 1
            || ! preg_match('/^[0-9a-f]{64}$/D', $expectedDigest)) {
            $this->deny();
        }

        $session = $this->lockSession($owner, $bearer);
        $draft = DB::table('capture_drafts')->where('id', $draftId)
            ->where('user_id', $session->ownerId)->lockForUpdate()->first(['id']);
        if ($draft === null || (int) DB::table('capture_draft_revisions')->where('draft_id', $draftId)->max('revision') !== $revision) {
            $this->deny();
        }
        $snapshot = $this->drafts->read($owner, $draftId, $revision);
        if (! $snapshot['complete_positive_shape'] || ! hash_equals($snapshot['payload_digest'], $expectedDigest)) {
            $this->deny();
        }
        $events = DB::table('capture_draft_review_events')->where('draft_id', $draftId)->where('revision', $revision);
        $review = (clone $events)->where('kind', 'reviewed')->first(['payload_digest']);
        if ($review === null || ! hash_equals($review->payload_digest, $expectedDigest)
            || (clone $events)->where('kind', 'consent_revoked')->exists()
            || $this->sessions->verify($owner, $bearer, 'access') != $session) {
            $this->deny();
        }

        return $snapshot + [
            'confirmation_session_id' => $session->sessionId,
            'confirmation_session_generation' => $session->generation,
        ];
    }

    private function record(User $owner, #[\SensitiveParameter] string $bearer, string $draftId,
        int $revision, string $expectedDigest, string $kind): array
    {
        if (! Str::isUuid($draftId) || strtolower($draftId) !== $draftId || $revision < 1
            || ! preg_match('/^[0-9a-f]{64}$/D', $expectedDigest)) {
            $this->deny();
        }
        return DB::transaction(function () use ($owner, $bearer, $draftId, $revision, $expectedDigest, $kind): array {
            $session = $this->lockSession($owner, $bearer);
            $draft = DB::table('capture_drafts')->where('id', $draftId)
                ->where('user_id', $session->ownerId)->lockForUpdate()->first(['id']);
            if ($draft === null || (int) DB::table('capture_draft_revisions')->where('draft_id', $draftId)->max('revision') !== $revision) {
                $this->deny();
            }
            $snapshot = $this->drafts->read($owner, $draftId, $revision);
            if (! hash_equals($snapshot['payload_digest'], $expectedDigest)) {
                $this->deny();
            }
            $events = DB::table('capture_draft_review_events')->where('draft_id', $draftId)->where('revision', $revision);
            if ($kind === 'reviewed' && (! $snapshot['complete_positive_shape']
                || (clone $events)->where('kind', 'consent_revoked')->exists())) {
                $this->deny();
            }

            // Recheck the bearer after potentially waiting for the draft lock.
            $current = $this->sessions->verify($owner, $bearer, 'access');
            if ($current != $session) {
                $this->deny();
            }
            $existing = (clone $events)->where('kind', $kind)->first(['payload_digest']);
            if ($existing === null) {
                DB::table('capture_draft_review_events')->insert([
                    'draft_id' => $draftId, 'revision' => $revision, 'kind' => $kind,
                    'payload_digest' => $expectedDigest, 'device_session_id' => $session->sessionId,
                    'device_generation' => $session->generation, 'recorded_at' => now(),
                ]);
            } elseif (! hash_equals($existing->payload_digest, $expectedDigest)) {
                $this->deny();
            }

            return [
                'contract' => 'capture_review_event_v1', 'draft_id' => $draftId,
                'draft_revision' => $revision, 'payload_digest' => $expectedDigest,
                'event' => $kind,
                // Proposed stable identity for P3 coordination, not authorization or replay proof.
                'proposed_operation_key' => 'capture.v1:'.hash('sha256', json_encode(
                    [1, 'capture_posting_operation', $session->ownerId, $draftId], JSON_THROW_ON_ERROR)),
                'review_recorded' => $kind === 'reviewed', 'posting_authority' => false,
                'notification_authority' => false,
            ];
        });
    }

    private function lockSession(User $owner, #[\SensitiveParameter] string $bearer): CurrentDeviceSession
    {
        $context = $this->sessions->verify($owner, $bearer, 'access');
        // Match P3 owner -> account ordering, and existing family -> token ordering.
        // Never acquire a draft lock first; the initial verifier only reads.
        $persistedOwner = DB::table('users')->where('id', $context->ownerId)->lockForUpdate()->first(['id']);
        if ($persistedOwner === null) {
            $this->deny();
        }
        $family = DB::table('device_sessions')->where('id', $context->sessionId)
            ->where('user_id', $context->ownerId)->lockForUpdate()->first(['id']);
        $token = DB::table('personal_access_tokens')->where('id', $context->credentialId)
            ->lockForUpdate()->first(['id']);
        if ($family === null || $token === null || $this->sessions->verify($owner, $bearer, 'access') != $context) {
            $this->deny();
        }
        return $context;
    }

    private function deny(): never
    {
        throw ValidationException::withMessages(['capture' => 'Capture review request cannot be accepted.']);
    }
}
