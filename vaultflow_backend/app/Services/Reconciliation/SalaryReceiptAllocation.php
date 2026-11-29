<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\FinancialDocument;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Explicit reviewed allocation of entire credits; no automatic qualification or posting. */
final class SalaryReceiptAllocation
{
    /** @param list<string> $movementIds */
    public function allocate(User $owner, string $obligationId, string $revisionId, string $payrollLinkId,
        string $operationId, array $movementIds, string $reason): array
    {
        foreach ([$obligationId, $revisionId, $payrollLinkId, $operationId] as $id) {
            if (! Str::isUuid($id)) {
                $this->fail();
            }
        }
        if (! array_is_list($movementIds) || $movementIds === [] || count($movementIds) > 100
            || trim($reason) === '' || mb_strlen($reason) > 1000) {
            $this->fail();
        }
        foreach ($movementIds as $id) {
            if (! is_string($id) || ! Str::isUuid($id)) {
                $this->fail();
            }
        }
        $movementIds = array_map('strtolower', $movementIds);
        sort($movementIds, SORT_STRING);
        if (count(array_unique($movementIds)) !== count($movementIds)) {
            $this->fail();
        }
        $reason = trim($reason);
        $digest = hash('sha256', json_encode([$obligationId, $revisionId, $payrollLinkId, $movementIds, $reason], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($owner, $obligationId, $revisionId, $payrollLinkId, $operationId, $movementIds, $reason, $digest): array {
            $ownerId = (int) $owner->getKey();
            // Same lock order as document review, staging and transfer confirmation.
            $documents = $this->documentIds($ownerId);
            $locked = FinancialDocument::query()->where('user_id', $ownerId)->whereIn('id', $documents)
                ->orderBy('id')->lockForUpdate()->pluck('id')->all();
            User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            if ($documents !== $locked || $documents !== $this->documentIds($ownerId)) {
                $this->fail();
            }
            $obligation = DB::table('salary_obligations')->where('id', $obligationId)->where('user_id', $ownerId)->first();
            $revision = DB::table('salary_obligation_revisions')->where('salary_obligation_id', $obligationId)->orderByDesc('version')->first();
            if ($obligation === null || $revision === null || $revision->id !== $revisionId) {
                $this->fail();
            }
            $payroll = (new ReviewedSalaryPayrollLink())->current($owner, $obligationId);
            if ($payroll === null || $payroll['id'] !== $payrollLinkId) {
                $this->fail();
            }
            $projection = (new CanonicalStatementMovements())->forOwner($owner);
            if ($projection['unresolved_import_ids'] !== []) {
                $this->fail();
            }
            $movements = $projection['movements'];
            $amounts = [];
            foreach ($movementIds as $id) {
                $row = $movements[$id] ?? null;
                if ($row === null || $row['amount_minor'] <= 0 || $row['currency'] !== $payroll['currency']
                    || $row['currency_scale'] !== $payroll['currency_scale'] || $row['booking_date'] > now()->toDateString()) {
                    $this->fail();
                }
                foreach ($row['source_evidence'] as $encrypted) {
                    $evidence = json_decode(Crypt::decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR);
                    if (! in_array($evidence['kind'] ?? 'unclassified', ['unclassified', 'transfer', 'salary'], true)) {
                        $this->fail();
                    }
                }
                $amounts[$id] = $row['amount_minor'];
            }
            if (DB::table('staged_transfer_active_legs')->whereIn('statement_import_row_id', $movementIds)->exists()) {
                $this->fail();
            }
            $prior = DB::table('salary_receipt_decisions')->where('user_id', $ownerId)->where('operation_id', $operationId)->first();
            if ($prior !== null) {
                if (! hash_equals($prior->payload_digest, $digest)
                    || DB::table('salary_receipt_reversals')->where('decision_id', $prior->id)->exists()
                    || DB::table('salary_receipt_active')->where('decision_id', $prior->id)->count() !== count($movementIds)) {
                    $this->fail();
                }
                return ['id' => $prior->id, 'allocated_minor' => array_sum($amounts), 'replayed' => true];
            }
            if (DB::table('salary_receipt_active')->whereIn('movement_id', $movementIds)->exists()) {
                $this->fail();
            }

            $active = DB::table('salary_receipt_active as a')
                ->join('salary_receipt_allocations as l', function ($join) {
                    $join->on('l.decision_id', '=', 'a.decision_id')->on('l.movement_id', '=', 'a.movement_id');
                })
                ->join('salary_receipt_decisions as d', 'd.id', '=', 'a.decision_id')
                ->where('d.user_id', $ownerId)->where('d.obligation_id', $obligationId)
                ->get(['a.movement_id', 'l.amount_minor', 'd.obligation_revision_id', 'd.payroll_link_id']);
            $total = 0;
            foreach ($active as $row) {
                if ($row->obligation_revision_id !== $revisionId || $row->payroll_link_id !== $payrollLinkId
                    || ! isset($movements[$row->movement_id])
                    || $movements[$row->movement_id]['amount_minor'] !== (int) $row->amount_minor) {
                    $this->fail();
                }
                $total += (int) $row->amount_minor;
            }
            $newTotal = array_sum($amounts);
            if ($total + $newTotal > $payroll['net_minor']) {
                $this->fail();
            }
            $id = (string) Str::uuid();
            DB::table('salary_receipt_decisions')->insert([
                'id' => $id, 'user_id' => $ownerId, 'obligation_id' => $obligationId,
                'obligation_revision_id' => $revisionId, 'payroll_link_id' => $payrollLinkId,
                'operation_id' => $operationId, 'payload_digest' => $digest,
                'encrypted_reason' => Crypt::encryptString($reason), 'decided_at' => now(),
            ]);
            foreach ($amounts as $movement => $amount) {
                DB::table('salary_receipt_allocations')->insert(['decision_id' => $id, 'movement_id' => $movement, 'amount_minor' => $amount]);
                DB::table('salary_receipt_active')->insert(['decision_id' => $id, 'movement_id' => $movement]);
            }
            return ['id' => $id, 'allocated_minor' => $newTotal, 'replayed' => false];
        }, 3);
    }

    public function reverse(User $owner, string $decisionId, string $reason): array
    {
        if (! Str::isUuid($decisionId) || trim($reason) === '' || mb_strlen($reason) > 1000) {
            $this->fail();
        }
        $reason = trim($reason);
        $digest = hash('sha256', $reason);

        return DB::transaction(function () use ($owner, $decisionId, $reason, $digest): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            if (! DB::table('salary_receipt_decisions')->where('user_id', $owner->getKey())->where('id', $decisionId)->exists()) {
                $this->fail();
            }
            $prior = DB::table('salary_receipt_reversals')->where('decision_id', $decisionId)->first();
            if ($prior !== null) {
                if (! hash_equals($prior->reason_digest, $digest)) {
                    $this->fail();
                }
                return ['id' => $prior->id, 'replayed' => true];
            }
            $expected = DB::table('salary_receipt_allocations')->where('decision_id', $decisionId)->count();
            if ($expected === 0 || DB::table('salary_receipt_active')->where('decision_id', $decisionId)->delete() !== $expected) {
                $this->fail();
            }
            $id = (string) Str::uuid();
            DB::table('salary_receipt_reversals')->insert([
                'id' => $id, 'decision_id' => $decisionId, 'reason_digest' => $digest,
                'encrypted_reason' => Crypt::encryptString($reason), 'reversed_at' => now(),
            ]);
            return ['id' => $id, 'replayed' => false];
        }, 3);
    }

    private function documentIds(int $ownerId): array
    {
        $bank = DB::table('statement_imports')->where('user_id', $ownerId)->select('financial_document_id');
        $payroll = DB::table('salary_payroll_links')->where('user_id', $ownerId)->select('financial_document_id');
        $ids = DB::query()->fromSub($bank->union($payroll), 'sources')->orderBy('financial_document_id')->limit(10001)->pluck('financial_document_id')->all();
        if (count($ids) > 10000) {
            $this->fail();
        }
        return $ids;
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['salary' => 'Current owned reviewed receipts and available payroll capacity are required.']);
    }
}
