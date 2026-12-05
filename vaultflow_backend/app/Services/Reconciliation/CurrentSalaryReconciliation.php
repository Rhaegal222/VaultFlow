<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\FinancialDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Current reviewed receipt evidence, never actual account or ledger completeness. */
final class CurrentSalaryReconciliation
{
    public function forObligation(User $owner, string $obligationId): array
    {
        if (! Str::isUuid($obligationId)) {
            $this->fail();
        }

        return DB::transaction(function () use ($owner, $obligationId): array {
            $ownerId = (int) $owner->getKey();
            $docs = $this->documentIds($ownerId);
            $locked = FinancialDocument::query()->where('user_id', $ownerId)->whereIn('id', $docs)
                ->orderBy('id')->lockForUpdate()->pluck('id')->all();
            User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            if ($docs !== $locked || $docs !== $this->documentIds($ownerId)) {
                $this->fail();
            }
            $obligation = DB::table('salary_obligations')->where('user_id', $ownerId)->where('id', $obligationId)->first();
            if ($obligation === null) {
                $this->fail();
            }
            $revision = DB::table('salary_obligation_revisions')->where('salary_obligation_id', $obligationId)->orderByDesc('version')->first();
            if ($revision === null) {
                $this->fail();
            }
            $payroll = (new ReviewedSalaryPayrollLink())->current($owner, $obligationId);
            $projection = (new CanonicalStatementMovements())->forOwner($owner);
            $rows = DB::table('salary_receipt_active as a')
                ->join('salary_receipt_allocations as l', function ($join) {
                    $join->on('l.decision_id', '=', 'a.decision_id')->on('l.movement_id', '=', 'a.movement_id');
                })
                ->join('salary_receipt_decisions as d', 'd.id', '=', 'a.decision_id')
                ->where('d.user_id', $ownerId)->where('d.obligation_id', $obligationId)
                ->orderBy('a.movement_id')->limit(10001)
                ->get(['a.movement_id', 'a.decision_id', 'l.amount_minor', 'd.obligation_revision_id', 'd.payroll_link_id']);
            if ($rows->count() > 10000) {
                $this->fail();
            }
            $valid = $projection['unresolved_import_ids'] === [];
            $total = 0;
            $allocations = [];
            foreach ($rows as $row) {
                $movement = $projection['movements'][$row->movement_id] ?? null;
                if ($payroll === null || $row->obligation_revision_id !== $revision->id
                    || $row->payroll_link_id !== $payroll['id'] || $movement === null
                    || $movement['amount_minor'] !== (int) $row->amount_minor
                    || $movement['currency'] !== $payroll['currency'] || $movement['currency_scale'] !== $payroll['currency_scale']
                    || $movement['booking_date'] > now()->toDateString()) {
                    $valid = false;
                    continue;
                }
                $total += (int) $row->amount_minor;
                $allocations[] = ['movement_id' => $row->movement_id, 'decision_id' => $row->decision_id, 'amount_minor' => (int) $row->amount_minor];
            }
            $net = $payroll['net_minor'] ?? null;
            $expected = $revision->expected_net_minor === null ? null : (int) $revision->expected_net_minor;
            if ($net !== null && $total > $net) {
                $valid = false;
            }
            $status = 'unmatched';
            if (! $valid) {
                $status = 'requires_review';
            } elseif ($net !== null && $net === $total && $total > 0) {
                $status = 'matched';
            } elseif ($total > 0) {
                $status = 'partial';
            }
            $due = $revision->due_date;

            return [
                'obligation_id' => $obligationId,
                'revision_id' => $revision->id,
                'payroll_link_id' => $payroll['id'] ?? null,
                'matching_status' => $status,
                'payroll_available' => $payroll !== null,
                'expected_net_minor' => $expected,
                'confirmed_payroll_net_minor' => $net,
                'allocated_minor' => $valid ? $total : null,
                'allocations' => $valid ? $allocations : [],
                'residual_minor' => $valid && $net !== null ? $net - $total : null,
                'payroll_expected_difference_minor' => $net !== null && $expected !== null ? $net - $expected : null,
                'currency' => 'EUR', 'currency_scale' => 2,
                'due_date' => $due,
                'due_status' => $due === null ? 'unknown' : (now()->toDateString() <= $due ? 'not_due' : 'past_due'),
                'coverage_status' => 'unknown', 'overdue' => false,
                'basis' => 'current_reviewed_allocations',
            ];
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
        throw ValidationException::withMessages(['salary' => 'A consistent owned salary evidence scope is required.']);
    }
}
