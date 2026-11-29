<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\FinancialDocument;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Preserve explicit proposed identity correspondence, never promote stale source rows. */
final class StatementRevisionReview
{
    /** Complete current-row mapping to a prior row or null, plus all unmatched prior rows. */
    public function record(User $owner, string $currentId, string $previousId, array $mapping, array $retired, string $reason): array
    {
        if (! Str::isUuid($currentId) || ! Str::isUuid($previousId) || $currentId === $previousId
            || count($mapping) > 10000 || count($retired) > 10000 || ! array_is_list($retired)
            || trim($reason) === '' || mb_strlen($reason) > 1000) {
            $this->fail();
        }
        foreach ($mapping as $source => $target) {
            if (! is_string($source) || ! Str::isUuid($source)
                || ($target !== null && (! is_string($target) || ! Str::isUuid($target)))) {
                $this->fail();
            }
        }
        foreach ($retired as $id) {
            if (! is_string($id) || ! Str::isUuid($id)) {
                $this->fail();
            }
        }
        ksort($mapping, SORT_STRING);
        sort($retired, SORT_STRING);
        $payload = json_encode(['current_import_id' => $currentId, 'previous_import_id' => $previousId,
            'mapping' => $mapping, 'retired' => $retired, 'reason' => trim($reason)], JSON_THROW_ON_ERROR);
        $digest = hash('sha256', $payload);

        return DB::transaction(function () use ($owner, $currentId, $previousId, $mapping, $retired, $payload, $digest): array {
            $current = $this->batch($owner, $currentId);
            if ($current === null) {
                $this->fail();
            }
            $document = FinancialDocument::query()->where('user_id', $owner->getKey())
                ->whereKey($current->financial_document_id)->lockForUpdate()->firstOrFail();
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $current = $this->batch($owner, $currentId);
            $previous = $this->batch($owner, $previousId);
            if ($current === null || $previous === null || $current->financial_document_id !== $document->id
                || $previous->financial_document_id !== $document->id || $current->asset_id !== $previous->asset_id
                || $current->currency !== $previous->currency || (int) $current->currency_scale !== (int) $previous->currency_scale
                || $document->status !== 'validated' || $document->validation_status !== 'validated'
                || (int) $document->revision !== (int) $current->revision
                || (int) $previous->revision >= (int) $current->revision
                || ! DB::table('document_reviews')->where('document_extraction_id', $current->document_extraction_id)->where('decision', 'confirm')->exists()
                || ! DB::table('document_reviews')->where('document_extraction_id', $previous->document_extraction_id)->where('decision', 'confirm')->exists()) {
                $this->fail();
            }
            $latest = DB::table('statement_imports as i')->join('document_extractions as e', 'e.id', '=', 'i.document_extraction_id')
                ->where('i.user_id', $owner->getKey())->where('i.financial_document_id', $document->id)
                ->where('e.revision', '<', $current->revision)->orderByDesc('e.revision')->value('i.id');
            if ($latest !== $previousId) {
                $this->fail();
            }
            $newRows = $this->rows($currentId);
            $oldRows = $this->rows($previousId);
            if ($newRows->count() !== (int) $current->row_count || $oldRows->count() !== (int) $previous->row_count
                || count($mapping) !== $newRows->count()) {
                $this->fail();
            }
            $consumed = [];
            foreach ($mapping as $id => $target) {
                $row = $newRows->get($id);
                if ($row === null) {
                    $this->fail();
                }
                if ($target === null) {
                    continue;
                }
                $old = $oldRows->get($target);
                if ($old === null || isset($consumed[$target]) || $row->booking_date !== $old->booking_date
                    || $row->value_date !== $old->value_date || (int) $row->amount_minor !== (int) $old->amount_minor) {
                    $this->fail();
                }
                $consumed[$target] = true;
            }
            foreach ($retired as $id) {
                if (! $oldRows->has($id) || isset($consumed[$id])) {
                    $this->fail();
                }
                $consumed[$id] = true;
            }
            if (count($consumed) !== $oldRows->count()) {
                $this->fail();
            }
            $existing = DB::table('statement_revision_reviews')->where('current_import_id', $currentId)->first();
            if ($existing !== null) {
                if ($existing->previous_import_id !== $previousId || ! hash_equals($existing->payload_digest, $digest)
                    || ! $this->matches($existing, $payload)) {
                    $this->fail();
                }
                return $this->receipt($existing->id, true);
            }
            $id = (string) Str::uuid();
            DB::table('statement_revision_reviews')->insert(['id' => $id,
                'user_id' => $owner->getKey(), 'current_import_id' => $currentId, 'previous_import_id' => $previousId,
                'payload_digest' => $digest, 'encrypted_evidence' => Crypt::encryptString($payload),
                'created_at' => now()]);
            return $this->receipt($id, false);
        }, 3);
    }

    /** Minimal historical receipt, not the current identity or posting state. */
    public function status(User $owner, string $currentId): array
    {
        $current = $this->batch($owner, $currentId);
        abort_if($current === null, 404);
        $review = DB::table('statement_revision_reviews')->where('user_id', $owner->getKey())
            ->where('current_import_id', $currentId)->first();
        if ($review === null) {
            return ['status' => 'not_recorded', 'identity_promoted' => false, 'posting_authority' => false];
        }
        try {
            $plain = Crypt::decryptString($review->encrypted_evidence);
            $payload = json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            $this->fail();
        }
        if (! hash_equals($review->payload_digest, hash('sha256', $plain))
            || ($payload['current_import_id'] ?? null) !== $currentId
            || ($payload['previous_import_id'] ?? null) !== $review->previous_import_id
            || $this->batch($owner, $review->previous_import_id) === null) {
            $this->fail();
        }
        return ['id' => $review->id, 'status' => 'revision_review_recorded', 'basis' => 'historical_review_receipt',
            'current_import_id' => $currentId, 'previous_import_id' => $review->previous_import_id,
            'created_at' => $review->created_at, 'identity_promoted' => false, 'posting_authority' => false];
    }

    private function matches(object $review, string $payload): bool
    {
        try {
            return hash_equals($payload, Crypt::decryptString($review->encrypted_evidence));
        } catch (DecryptException) {
            return false;
        }
    }

    private function batch(User $owner, string $id): ?object
    {
        return DB::table('statement_imports as i')->join('document_extractions as e', 'e.id', '=', 'i.document_extraction_id')
            ->where('i.user_id', $owner->getKey())->where('i.id', $id)->first(['i.*', 'e.revision']);
    }

    private function rows(string $id): \Illuminate\Support\Collection
    {
        return DB::table('statement_import_rows')->where('statement_import_id', $id)
            ->limit(10001)->get()->keyBy('id');
    }

    private function receipt(string $id, bool $replayed): array
    {
        return ['id' => $id, 'replayed' => $replayed, 'status' => 'revision_review_recorded',
            'identity_promoted' => false, 'posting_authority' => false];
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['revision' => 'A complete consistent review of current and previous owned statement revisions is required.']);
    }
}
