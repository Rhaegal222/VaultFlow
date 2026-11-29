<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\MinorAmount;
use App\Data\Reconciliation\TransferLeg;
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
    public function confirmExact(User $owner, string $outflowId, string $inflowId, int $windowDays = 3): array
    {
        if (! Str::isUuid($outflowId) || ! Str::isUuid($inflowId) || $outflowId === $inflowId
            || $windowDays < 0 || $windowDays > TransferMatchingPolicy::MAX_WINDOW_DAYS) {
            $this->fail();
        }

        return DB::transaction(function () use ($owner, $outflowId, $inflowId, $windowDays): array {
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

            $current = DB::table('statement_imports as i')
                ->join('financial_documents as d', 'd.id', '=', 'i.financial_document_id')
                ->join('document_extractions as e', 'e.id', '=', 'i.document_extraction_id')
                ->join('document_reviews as v', 'v.document_extraction_id', '=', 'e.id')
                ->where('i.user_id', $ownerId)->where('d.user_id', $ownerId)
                ->whereColumn('e.financial_document_id', 'd.id')->whereColumn('e.revision', 'd.revision')
                ->where('d.status', 'validated')->where('d.validation_status', 'validated')->where('v.decision', 'confirm');
            // No incomplete uniqueness assertion while current duplicates are quarantined.
            if ((clone $current)->where('i.status', '!=', 'staged')->exists()) {
                $this->fail();
            }
            $rows = (clone $current)->join('statement_import_rows as r', 'r.statement_import_id', '=', 'i.id')
                ->orderBy('r.id')->limit(TransferMatchingPolicy::MAX_LEGS + 1)
                ->get(['r.id', 'r.booking_date', 'r.amount_minor', 'r.encrypted_evidence', 'i.asset_id', 'i.currency', 'i.currency_scale']);
            if ($rows->count() > TransferMatchingPolicy::MAX_LEGS) {
                $this->fail();
            }

            $legs = [];
            foreach ($rows as $row) {
                $evidence = json_decode(Crypt::decryptString($row->encrypted_evidence), true, 512, JSON_THROW_ON_ERROR);
                $kind = $evidence['kind'] ?? 'unclassified';
                $legs[$row->id] = new TransferLeg($ownerId, $row->id, $row->asset_id, $row->booking_date,
                    new MinorAmount((int) $row->amount_minor, $row->currency, (int) $row->currency_scale),
                    in_array($kind, ['unclassified', 'transfer', 'internal_transfer'], true));
            }
            if (! isset($legs[$outflowId], $legs[$inflowId]) || $legs[$outflowId]->amount->minor >= 0
                || $legs[$inflowId]->amount->minor <= 0) {
                $this->fail();
            }
            $decisions = (new TransferMatchingPolicy($windowDays))->evaluate($ownerId, array_values($legs));
            if ($decisions[$outflowId]->status !== ReconciliationStatus::Reconciled
                || $decisions[$outflowId]->matchedId !== $inflowId
                || $decisions[$inflowId]->matchedId !== $outflowId) {
                $this->fail();
            }

            $pairs = DB::table('staged_transfer_reconciliations')->where('user_id', $ownerId);
            $existing = (clone $pairs)->where('outflow_row_id', $outflowId)->where('inflow_row_id', $inflowId)->first();
            $active = DB::table('staged_transfer_active_legs')->whereIn('statement_import_row_id', [$outflowId, $inflowId])->get();
            if ($existing !== null) {
                if ((int) $existing->window_days !== $windowDays || $existing->policy_version !== TransferMatchingPolicy::VERSION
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
            DB::table('staged_transfer_reconciliations')->insert([
                'id' => $id, 'user_id' => $ownerId,
                'outflow_row_id' => $outflowId, 'inflow_row_id' => $inflowId,
                'policy_version' => TransferMatchingPolicy::VERSION, 'window_days' => $windowDays, 'decided_at' => now(),
            ]);
            DB::table('staged_transfer_active_legs')->insert([
                ['statement_import_row_id' => $outflowId, 'reconciliation_id' => $id],
                ['statement_import_row_id' => $inflowId, 'reconciliation_id' => $id],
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
        throw ValidationException::withMessages(['transfer' => 'Current unique exact transfer evidence or a consistent reversal is required.']);
    }
}
