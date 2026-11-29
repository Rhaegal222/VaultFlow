<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\DateRange;
use App\Enums\ReconciliationStatus;
use App\Models\FinancialDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Historical review receipt plus current evidence check, never posting authority. */
final class CurrentTransferDecision
{
    public function forDecision(User $owner, string $id): array
    {
        if (! Str::isUuid($id)) {
            throw new ModelNotFoundException();
        }

        return DB::transaction(function () use ($owner, $id): array {
            $ownerId = (int) $owner->getKey();
            $docs = $this->documentIds($ownerId);
            $locked = FinancialDocument::query()->where('user_id', $ownerId)->whereIn('id', $docs)
                ->orderBy('id')->lockForUpdate()->pluck('id')->all();
            User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            if ($docs !== $locked || $docs !== $this->documentIds($ownerId)) {
                $this->fail();
            }

            $pair = DB::table('staged_transfer_reconciliations')->where('user_id', $ownerId)->where('id', $id)->first();
            $rejected = $pair === null;
            if ($rejected) {
                $pair = DB::table('staged_transfer_rejections')->where('user_id', $ownerId)->where('id', $id)->first();
            }
            if ($pair === null) {
                throw new ModelNotFoundException();
            }
            $reopening = $rejected ? DB::table('staged_transfer_reopenings')->where('rejection_id', $id)->first(['id', 'reopened_at']) : null;
            $subsequent = $reopening === null ? null : DB::table('staged_transfer_reconciliations')->where('user_id', $ownerId)
                ->where('outflow_row_id', $pair->outflow_row_id)->where('inflow_row_id', $pair->inflow_row_id)->value('id');
            $kind = $rejected ? 'rejected_candidate' : $pair->decision_kind;
            $outId = $pair->outflow_row_id;
            $inId = $pair->inflow_row_id;
            $reversal = $rejected ? null : DB::table('staged_transfer_reversals')->where('reconciliation_id', $id)->first(['id', 'reversed_at']);
            $membership = ! $rejected && DB::table('staged_transfer_active_legs')->where('reconciliation_id', $id)
                ->whereIn('statement_import_row_id', [$outId, $inId])->count() === 2;
            $projection = (new CanonicalStatementMovements())->forOwner($owner);
            $legs = (new CanonicalTransferLegs())->fromProjection($ownerId, $projection);
            $out = $legs[$outId] ?? null;
            $in = $legs[$inId] ?? null;
            $valid = $out !== null && $in !== null && $out->eligible && $in->eligible
                && $out->accountId !== $in->accountId && $out->amount->minor < 0 && $in->amount->minor > 0
                && $out->amount->compatibleWith($in->amount)
                && $out->amount->minor + $in->amount->minor === (int) $pair->residual_minor
                && DateRange::date($out->bookedOn)->diff(DateRange::date($in->bookedOn))->days <= (int) $pair->window_days;
            $configuration = (new TransferWindowRegistry())->current($owner);
            $blocker = null;
            if (! $valid) {
                $blocker = 'source_no_longer_current';
            } elseif ($projection['unresolved_import_ids'] !== []) {
                $blocker = 'unresolved_overlap';
            } elseif ($pair->policy_version !== TransferMatchingPolicy::VERSION) {
                $blocker = 'policy_version_changed';
            } elseif ($pair->transfer_window_id !== $configuration['id'] || (int) $pair->window_days !== $configuration['window_days']) {
                $blocker = 'window_configuration_changed';
            } elseif (! $rejected && $reversal === null && ! $membership) {
                $blocker = 'active_membership_changed';
            } elseif ($kind === 'exact' && $reversal === null) {
                $decisions = (new TransferMatchingPolicy((int) $pair->window_days))->evaluate($ownerId, array_values($legs));
                if ($decisions[$outId]->status !== ReconciliationStatus::Reconciled || $decisions[$outId]->matchedId !== $inId
                    || $decisions[$inId]->matchedId !== $outId) {
                    $blocker = 'uniqueness_changed';
                }
            }

            return [
                'id' => $pair->id, 'historical_kind' => $kind, 'decided_at' => $pair->decided_at,
                'outflow_id' => $outId, 'inflow_id' => $inId, 'residual_minor' => (int) $pair->residual_minor,
                'residual_classification' => $rejected ? null : $pair->residual_classification,
                'policy_version' => $pair->policy_version, 'window_days' => (int) $pair->window_days,
                'transfer_window_id' => $pair->transfer_window_id, 'current_window' => $configuration,
                'source_current' => $valid, 'active_membership' => $membership,
                'current_status' => $rejected ? ($reopening === null ? 'rejected' : ($subsequent === null ? 'reopened' : 'superseded')) : ($reversal !== null ? 'reversed' : ($blocker === null ? 'reconciled' : 'requires_review')),
                'reopening_id' => $reopening?->id, 'reopened_at' => $reopening?->reopened_at, 'subsequent_confirmation_id' => $subsequent,
                'reversal_id' => $reversal?->id, 'reversed_at' => $reversal?->reversed_at,
                'blocker' => $blocker, 'basis' => 'current_canonical_evidence_and_historical_review',
                'posting_authority' => false,
            ];
        }, 3);
    }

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
        throw ValidationException::withMessages(['transfer' => 'A consistent owned transfer evidence scope is required.']);
    }
}
