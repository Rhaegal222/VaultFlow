<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Models\User;
use App\Services\Reconciliation\CurrentSalaryReconciliation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** P2 remains the sole salary matching engine; P3 books actual reviewed receipt amounts only. */
final class SalaryPostingBasis
{
    /** Called under the document-then-owner lock scope. */
    public function forMovement(User $owner, array $leg): ?array
    {
        $decision = DB::table('salary_receipt_active as a')->join('salary_receipt_decisions as d', 'd.id', '=', 'a.decision_id')
            ->where('d.user_id', $owner->getKey())->where('a.movement_id', $leg['id'])->first(['d.*']);
        if ($decision === null) {
            return null;
        }
        $status = (new CurrentSalaryReconciliation())->forObligation($owner, $decision->obligation_id);
        $matches = array_values(array_filter($status['allocations'], fn (array $a) =>
            $a['movement_id'] === $leg['id'] && $a['decision_id'] === $decision->id && $a['amount_minor'] === $leg['amount_minor']));
        if (! in_array($status['matching_status'], ['matched', 'partial'], true) || count($matches) !== 1
            || $leg['amount_minor'] <= 0 || $status['revision_id'] !== $decision->obligation_revision_id
            || $status['payroll_link_id'] !== $decision->payroll_link_id
            || $status['currency'] !== $leg['currency'] || $status['currency_scale'] !== $leg['currency_scale']) {
            throw ValidationException::withMessages(['salary' => 'Current reviewed receipt required.']);
        }
        foreach (array_chunk($leg['source_ids'], 500) as $ids) {
            if (DB::table('staged_transfer_reconciliations')->where('user_id', $owner->getKey())
                ->where(fn ($q) => $q->whereIn('outflow_row_id', $ids)->orWhereIn('inflow_row_id', $ids))->exists()
                || DB::table('salary_receipt_allocations')->whereIn('movement_id', $ids)
                    ->where(fn ($q) => $q->where('movement_id', '<>', $leg['id'])->orWhere('decision_id', '<>', $decision->id))->exists()) {
                throw ValidationException::withMessages(['salary' => 'Conflicting historical allocation requires review.']);
            }
        }

        return ['decision_id' => $decision->id, 'obligation_id' => $decision->obligation_id,
            'obligation_revision_id' => $decision->obligation_revision_id, 'payroll_link_id' => $decision->payroll_link_id];
    }

    /** Revalidate the original evidence digest; no posting or change of reconciliation state. */
    public function matches(User $owner, object $posting): bool
    {
        try {
            $request = app(LedgerJournal::class)->prepareStatementMovement($owner, $posting->canonical_movement_id, $posting->operation_key);

            return hash_equals($posting->payload_digest, $request->payloadDigest);
        } catch (ValidationException) {
            return false;
        }
    }
}
