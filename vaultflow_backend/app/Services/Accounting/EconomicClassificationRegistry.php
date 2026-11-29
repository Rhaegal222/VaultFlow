<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** LMF-07: explicit owner-authorized revisions for manual single-leg cash postings only. */
final class EconomicClassificationRegistry
{
    public function manual(User $owner, string $postingId, int $expectedVersion, string $operationKey, string $kind, string $reason): array
    {
        return $this->append($owner, $postingId, $expectedVersion, $operationKey, 'manual', $kind, null, $reason);
    }

    /** Stores a supplied suggestion only; does not invoke an AI provider or authorize an economic decision. */
    public function draft(User $owner, string $postingId, int $expectedVersion, string $operationKey, string $kind, string $reason): array
    {
        return $this->append($owner, $postingId, $expectedVersion, $operationKey, 'ai_draft', $kind, null, $reason);
    }

    public function acceptDraft(User $owner, string $postingId, int $expectedVersion, string $operationKey, string $proposalId, string $reason): array
    {
        return $this->append($owner, $postingId, $expectedVersion, $operationKey, 'accepted_ai', null, $proposalId, $reason);
    }

    /** Current accepted decision and stream version, separate from any pending draft. */
    public function current(User $owner, string $postingId): array
    {
        if (! Str::isUuid($postingId)) {
            $this->fail('Invalid posting identity.');
        }

        return DB::transaction(function () use ($owner, $postingId): array {
            $ownerId = (int) $owner->getKey();
            User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            $posting = $this->ownedPosting($ownerId, $postingId);
            $stream = DB::table('ledger_classification_revisions')->where('user_id', $ownerId)->where('posting_id', $postingId);
            $latest = (clone $stream)->orderByDesc('version')->first();
            $accepted = (clone $stream)->whereIn('decision_kind', ['manual', 'accepted_ai'])->orderByDesc('version')->first();
            $active = ! DB::table('ledger_postings')->where('reversal_of', $posting->id)->exists();

            return ['version' => (int) ($latest?->version ?? 0),
                'accepted' => $accepted === null ? null : $this->receipt($accepted, false),
                'pending_draft' => $latest?->decision_kind === 'ai_draft' ? $this->receipt($latest, false) : null,
                'active' => $active, 'posting_authority' => false];
        }, 3);
    }

    private function append(User $owner, string $postingId, int $expectedVersion, string $operationKey, string $decision, ?string $kind, ?string $proposalId, string $reason): array
    {
        $reason = trim($reason);
        if (! Str::isUuid($postingId) || strtolower($postingId) !== $postingId
            || $expectedVersion < 0 || $expectedVersion >= 2147483647
            || ! preg_match('/^[A-Za-z0-9._:-]{1,128}$/D', $operationKey)
            || $reason === '' || strlen($reason) > 1024
            || ($decision === 'accepted_ai' ? ! is_string($proposalId) || ! Str::isUuid($proposalId)
                : ! in_array($kind, ['income', 'expense', 'unclassified'], true))) {
            $this->fail('Invalid classification command.');
        }
        $digest = hash('sha256', json_encode([1, $postingId, $expectedVersion, $decision, $kind, $proposalId, $reason], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($owner, $postingId, $expectedVersion, $operationKey, $decision, $kind, $proposalId, $reason, $digest): array {
            $ownerId = (int) $owner->getKey();
            User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            $p = $this->ownedPosting($ownerId, $postingId);
            $prior = DB::table('ledger_classification_revisions')->where('user_id', $ownerId)->where('operation_key', $operationKey)->first();
            if ($prior !== null) {
                if (! hash_equals($prior->payload_digest, $digest)) {
                    $this->fail('Classification operation key conflict.');
                }

                return $this->receipt($prior, true);
            }
            if ($p->provenance !== 'manual_declared' || ! in_array($p->kind, ['deposit', 'withdrawal'], true)
                || DB::table('ledger_postings')->where('reversal_of', $postingId)->exists()
                || DB::table('ledger_period_closures')->where('user_id', $ownerId)->where('asset_id', $p->asset_id)
                    ->where('month_start', '>=', substr($p->booked_on, 0, 7).'-01')->exists()) {
                $this->fail('Classification target is closed, corrected or not supported.');
            }
            $stream = DB::table('ledger_classification_revisions')->where('user_id', $ownerId)->where('posting_id', $postingId);
            $latest = (clone $stream)->orderByDesc('version')->first();
            if ((int) ($latest?->version ?? 0) !== $expectedVersion) {
                $this->fail('Classification revision changed.');
            }
            if ($decision === 'accepted_ai') {
                if ($latest?->id !== $proposalId || $latest?->decision_kind !== 'ai_draft'
                    || (clone $stream)->where('decision_kind', 'manual')->exists()) {
                    $this->fail('Current AI draft required; manual decisions have precedence.');
                }
                $kind = $latest->economic_kind;
            }
            if (($kind === 'income' && (int) $p->delta_minor <= 0) || ($kind === 'expense' && (int) $p->delta_minor >= 0)) {
                $this->fail('Economic kind conflicts with the posting direction.');
            }
            $id = (string) Str::uuid();
            DB::table('ledger_classification_revisions')->insert([
                'id' => $id, 'user_id' => $ownerId, 'posting_id' => $postingId, 'version' => $expectedVersion + 1,
                'decision_kind' => $decision, 'economic_kind' => $kind, 'proposal_id' => $proposalId,
                'operation_key' => $operationKey, 'payload_digest' => $digest, 'encrypted_reason' => Crypt::encryptString($reason),
            ]);

            return $this->receipt(DB::table('ledger_classification_revisions')->where('id', $id)->first(), false);
        }, 3);
    }

    private function ownedPosting(int $ownerId, string $id): object
    {
        $p = DB::table('ledger_postings')->where('user_id', $ownerId)->where('id', $id)->first();
        if ($p === null) {
            throw new ModelNotFoundException();
        }

        return $p;
    }

    private function receipt(object $row, bool $replayed): array
    {
        return ['id' => $row->id, 'posting_id' => $row->posting_id, 'version' => (int) $row->version,
            'decision_kind' => $row->decision_kind, 'economic_kind' => $row->economic_kind,
            'proposal_id' => $row->proposal_id, 'recorded_at' => $row->recorded_at, 'replayed' => $replayed];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['classification' => $message]);
    }
}
