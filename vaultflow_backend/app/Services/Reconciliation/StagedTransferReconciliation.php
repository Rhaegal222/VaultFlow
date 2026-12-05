<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Enums\ReconciliationStatus;
use App\Models\FinancialDocument;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** P2 evidence decisions only. P3 owns financial posting. */
final class StagedTransferReconciliation
{
    /** @return array{id:string,replayed:bool} */
    public function confirmExact(User $owner, string $outflowId, string $inflowId, ?int $windowDays = null): array
    {
        return $this->confirm($owner, $outflowId, $inflowId, $windowDays, null, null);
    }

    /** Explicit review of a one-minor-unit difference; never adjusts or posts money. */
    public function confirmResidual(User $owner, string $outflowId, string $inflowId, string $classification, string $reason): array
    {
        if (! in_array($classification, ['fee', 'other'], true) || trim($reason) === '' || mb_strlen($reason) > 1000) {
            $this->fail();
        }

        return $this->confirm($owner, $outflowId, $inflowId, null, $classification, trim($reason));
    }

    /** Explicit selection of an exact pair, including ambiguous candidates. */
    public function confirmReviewedExact(User $owner, string $outflowId, string $inflowId, string $reason): array
    {
        if (trim($reason) === '' || mb_strlen($reason) > 1000) {
            $this->fail();
        }

        return $this->confirm($owner, $outflowId, $inflowId, null, null, trim($reason));
    }

    /** Reject a specific eligible pair, without suppressing ambiguity in the automatic policy. */
    public function rejectCandidate(User $owner, string $outflowId, string $inflowId, string $reason): array
    {
        if (trim($reason) === '' || mb_strlen($reason) > 1000) {
            $this->fail();
        }

        return $this->confirm($owner, $outflowId, $inflowId, null, null, trim($reason), true);
    }

    private function confirm(User $owner, string $outflowId, string $inflowId, ?int $windowDays, ?string $classification, ?string $reason, bool $reject = false): array
    {
        $outflowId = strtolower($outflowId);
        $inflowId = strtolower($inflowId);
        if (! Str::isUuid($outflowId) || ! Str::isUuid($inflowId) || $outflowId === $inflowId
            || ($windowDays !== null && ($windowDays < 0 || $windowDays > TransferMatchingPolicy::MAX_WINDOW_DAYS))) {
            $this->fail();
        }

        return DB::transaction(function () use ($owner, $outflowId, $inflowId, $windowDays, $classification, $reason, $reject): array {
            $ownerId = (int) $owner->getKey();
            // The import writer locks document -> owner. Lock the complete existing
            // source scope before owner, then reject if a new import expanded it.
            $documentIds = $this->documentIds($ownerId);
            $locked = FinancialDocument::query()->where('user_id', $ownerId)->whereIn('id', $documentIds)
                ->orderBy('id')->lockForUpdate()->pluck('id')->all();
            User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            if ($documentIds !== $locked || $documentIds !== $this->documentIds($ownerId)) {
                $this->fail();
            }

            $configuration = (new TransferWindowRegistry())->current($owner);
            if ($windowDays !== null && $windowDays !== $configuration['window_days']) {
                $this->fail();
            }
            $windowDays = $configuration['window_days'];

            $projection = (new CanonicalStatementMovements())->forOwner($owner);
            // Do not certify uniqueness over an unresolved or incomplete evidence scope.
            if ($projection['unresolved_import_ids'] !== []) {
                $this->fail();
            }

            $legs = (new CanonicalTransferLegs())->fromProjection($ownerId, $projection);
            if (! isset($legs[$outflowId], $legs[$inflowId]) || $legs[$outflowId]->amount->minor >= 0
                || $legs[$inflowId]->amount->minor <= 0) {
                $this->fail();
            }
            $out = $legs[$outflowId];
            $in = $legs[$inflowId];
            $residual = $out->amount->minor + $in->amount->minor;
            $reviewed = $reason !== null;
            $kind = $reviewed ? ($classification === null ? 'reviewed_exact' : 'reviewed_residual') : 'exact';
            $digest = $reviewed ? hash('sha256', json_encode([$classification, $reason], JSON_THROW_ON_ERROR)) : null;
            if ($reviewed) {
                if (! $out->eligible || ! $in->eligible || $out->accountId === $in->accountId
                    || ! $out->amount->compatibleWith($in->amount)
                    || \App\Data\Reconciliation\DateRange::date($out->bookedOn)->diff(\App\Data\Reconciliation\DateRange::date($in->bookedOn))->days > $windowDays
                    || ($reject ? abs($residual) > 1 : abs($residual) !== ($classification === null ? 0 : 1))
                    || ($classification === 'fee' && $residual >= 0)) {
                    $this->fail();
                }
            } else {
                $decisions = (new TransferMatchingPolicy($windowDays))->evaluate($ownerId, array_values($legs));
                if ($decisions[$outflowId]->status !== ReconciliationStatus::Reconciled
                    || $decisions[$outflowId]->matchedId !== $inflowId
                    || $decisions[$inflowId]->matchedId !== $outflowId) {
                    $this->fail();
                }
            }

            $rejections = DB::table('staged_transfer_rejections')->where('user_id', $ownerId)
                ->where('outflow_row_id', $outflowId)->where('inflow_row_id', $inflowId);
            $rejected = $rejections->first();
            if ($rejected !== null) {
                if ($reject && hash_equals($rejected->review_digest, $digest)) {
                    return ['id' => $rejected->id, 'replayed' => true];
                }
                // A reopening preserves the rejection but allows explicit reconsideration.
                // Never promote a previously rejected pair automatically.
                if ($reject || ! $reviewed || ! DB::table('staged_transfer_reopenings')->where('rejection_id', $rejected->id)->exists()) {
                    $this->fail();
                }
            }

            if (DB::table('salary_receipt_active')->whereIn('movement_id', [$outflowId, $inflowId])->exists()) {
                $this->fail();
            }
            $pairs = DB::table('staged_transfer_reconciliations')->where('user_id', $ownerId);
            $existing = (clone $pairs)->where('outflow_row_id', $outflowId)->where('inflow_row_id', $inflowId)->first();
            $active = DB::table('staged_transfer_active_legs')->whereIn('statement_import_row_id', [$outflowId, $inflowId])->get();
            if ($existing !== null) {
                if ($reject) {
                    $this->fail();
                }
                if ($existing->transfer_window_id !== $configuration['id'] || (int) $existing->window_days !== $windowDays || $existing->policy_version !== TransferMatchingPolicy::VERSION
                    || $existing->decision_kind !== $kind
                    || (int) $existing->residual_minor !== $residual || $existing->review_digest !== $digest
                    || $active->count() !== 2 || $active->contains(fn ($row) => $row->reconciliation_id !== $existing->id)) {
                    $this->fail();
                }
                return ['id' => $existing->id, 'replayed' => true];
            }
            // Reversed or formerly paired legs require a separate manual workflow.
            if ($active->isNotEmpty() || (clone $pairs)->where(function ($query) use ($outflowId, $inflowId) {
                $query->whereIn('outflow_row_id', [$outflowId, $inflowId])->orWhereIn('inflow_row_id', [$outflowId, $inflowId]);
            })->exists()) {
                $this->fail();
            }
            $id = (string) Str::uuid();
            $snapshot = (new TransferDecisionEvidence())->capture(
                $id, $ownerId, $reject ? 'rejected_candidate' : $kind, $outflowId, $inflowId,
                $configuration, $projection, $legs, $residual, $classification, $digest
            );
            if ($reject) {
                DB::table('staged_transfer_rejections')->insert([
                    'id' => $id, 'user_id' => $ownerId,
                    'outflow_row_id' => $outflowId, 'inflow_row_id' => $inflowId,
                    'policy_version' => TransferMatchingPolicy::VERSION, 'window_days' => $windowDays, 'transfer_window_id' => $configuration['id'],
                    'residual_minor' => $residual, 'review_digest' => $digest,
                    'encrypted_review_reason' => Crypt::encryptString($reason), 'decided_at' => now(),
                ] + $snapshot);

                return ['id' => $id, 'replayed' => false];
            }
            DB::table('staged_transfer_reconciliations')->insert([
                'id' => $id, 'user_id' => $ownerId,
                'outflow_row_id' => $outflowId, 'inflow_row_id' => $inflowId,
                'policy_version' => TransferMatchingPolicy::VERSION, 'window_days' => $windowDays, 'transfer_window_id' => $configuration['id'], 'decided_at' => now(),
                'decision_kind' => $kind, 'residual_minor' => $residual,
                'residual_classification' => $classification, 'review_digest' => $digest,
                'encrypted_review_reason' => $reason === null ? null : Crypt::encryptString($reason),
            ] + $snapshot);
            DB::table('staged_transfer_active_legs')->insert([
                ['statement_import_row_id' => $outflowId, 'reconciliation_id' => $id],
                ['statement_import_row_id' => $inflowId, 'reconciliation_id' => $id],
            ]);

            return ['id' => $id, 'replayed' => false];
        }, 3);
    }

    /** Reopen a historical rejection for explicit review only; no movement is reserved. */
    public function reopenCandidate(User $owner, string $rejectionId, string $reason): array
    {
        if (! Str::isUuid($rejectionId) || trim($reason) === '' || mb_strlen($reason) > 1000) {
            $this->fail();
        }
        $reason = trim($reason);
        $digest = hash('sha256', $reason);

        return DB::transaction(function () use ($owner, $rejectionId, $reason, $digest): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $rejection = DB::table('staged_transfer_rejections')->where('user_id', $owner->getKey())
                ->where('id', $rejectionId)->first();
            if ($rejection === null) {
                $this->fail();
            }
            $prior = DB::table('staged_transfer_reopenings')->where('rejection_id', $rejectionId)->first();
            if ($prior !== null) {
                if (! hash_equals($prior->reason_digest, $digest)) {
                    $this->fail();
                }
                return ['id' => $prior->id, 'replayed' => true];
            }
            $id = (string) Str::uuid();
            DB::table('staged_transfer_reopenings')->insert([
                'id' => $id, 'rejection_id' => $rejectionId, 'reason_digest' => $digest,
                'encrypted_reason' => Crypt::encryptString($reason), 'reopened_at' => now(),
            ]);

            return ['id' => $id, 'replayed' => false];
        }, 3);
    }

    /** Reversal may be necessary even after source invalidation. No source amounts change. */
    public function reverse(User $owner, string $id, string $reason): array
    {
        if (! Str::isUuid($id) || trim($reason) === '' || mb_strlen($reason) > 1000) {
            $this->fail();
        }
        $reason = trim($reason);
        $digest = hash('sha256', $reason);

        return DB::transaction(function () use ($owner, $id, $reason, $digest): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $pair = DB::table('staged_transfer_reconciliations')->where('user_id', $owner->getKey())->where('id', $id)->first();
            if ($pair === null) {
                $this->fail();
            }
            $prior = DB::table('staged_transfer_reversals')->where('reconciliation_id', $id)->first();
            if ($prior !== null) {
                if (! hash_equals($prior->reason_digest, $digest)) {
                    $this->fail();
                }
                return ['id' => $prior->id, 'replayed' => true];
            }
            if (DB::table('staged_transfer_active_legs')->where('reconciliation_id', $id)->delete() !== 2) {
                $this->fail();
            }
            $reversalId = (string) Str::uuid();
            DB::table('staged_transfer_reversals')->insert([
                'id' => $reversalId, 'reconciliation_id' => $id, 'reason_digest' => $digest,
                'encrypted_reason' => Crypt::encryptString($reason), 'reversed_at' => now(),
            ]);

            return ['id' => $reversalId, 'replayed' => false];
        }, 3);
    }

    /** @return list<string> */
    private function documentIds(int $ownerId): array
    {
        $ids = DB::table('statement_imports')->where('user_id', $ownerId)->distinct()
            ->orderBy('financial_document_id')->limit(10001)->pluck('financial_document_id')->all();
        if (count($ids) > 10000) {
            $this->fail();
        }
        return $ids;
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['transfer' => 'Current eligible transfer evidence and a consistent review or reversal are required.']);
    }
}
