<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\DateRange;
use App\Data\Reconciliation\SalaryReceiptCandidate;
use App\Data\Reconciliation\SalaryReconciliationInput;
use InvalidArgumentException;

/** CON-08 pure proposal kernel. Persistence must independently authorize and lock all allocations. */
final class SalaryReconciliationService
{
    private const MAX_SUBSET_CANDIDATES = 16;

    /**
     * @param list<SalaryReconciliationInput> $inputs Complete eligible obligation scope.
     * @param list<SalaryReceiptCandidate> $receipts Complete qualified receipt scope.
     * @return array<string,array>
     */
    public function evaluate(int $ownerId, string $asOf, array $inputs, array $receipts): array
    {
        DateRange::date($asOf);
        if ($ownerId < 1 || count($inputs) > 100 || count($receipts) > 1000) {
            throw new InvalidArgumentException('Unsupported salary reconciliation scope.');
        }
        $byId = [];
        foreach ($inputs as $input) {
            if (! $input instanceof SalaryReconciliationInput || $input->obligation->ownerId !== $ownerId
                || isset($byId[$input->obligationId])) {
                throw new InvalidArgumentException('Invalid or duplicate salary obligation.');
            }
            $byId[$input->obligationId] = $input;
        }
        $seen = [];
        $linked = $unique = $contested = [];
        foreach ($receipts as $receipt) {
            if (! $receipt instanceof SalaryReceiptCandidate || $receipt->ownerId !== $ownerId || isset($seen[$receipt->movementId])) {
                throw new InvalidArgumentException('Invalid or duplicate salary receipt.');
            }
            $seen[$receipt->movementId] = true;
            foreach ($receipt->eligibleObligationIds as $id) {
                if (! isset($byId[$id])) {
                    throw new InvalidArgumentException('Incomplete obligation scope.');
                }
            }
            if ($receipt->bookingDate > $asOf) {
                continue;
            }
            if ($receipt->explicitObligationId !== null) {
                $linked[$receipt->explicitObligationId][] = $receipt;
            } elseif (count($receipt->eligibleObligationIds) === 1) {
                $unique[$receipt->eligibleObligationIds[0]][] = $receipt;
            } else {
                foreach ($receipt->eligibleObligationIds as $id) {
                    $contested[$id][] = $receipt;
                }
            }
        }

        ksort($byId, SORT_STRING);
        $result = [];
        foreach ($byId as $id => $input) {
            $result[$id] = $this->resolve($input, $linked[$id] ?? [], $unique[$id] ?? [], $contested[$id] ?? [], $asOf);
        }

        return $result;
    }

    private function resolve(SalaryReconciliationInput $input, array $linked, array $unique, array $contested, string $asOf): array
    {
        $target = $input->confirmedPayrollNet;
        $expected = $input->obligation->expectedNet;
        $allocated = [];
        $observed = 0;
        $status = 'unmatched';
        $conflict = false;
        foreach ($linked as $receipt) {
            if ($target !== null && ! $target->compatibleWith($receipt->amount)) {
                $conflict = true;
            }
            // Without a confirmed target, only a homogeneous explicitly linked amount can be shown.
            if ($target === null && $linked[0]->amount->compatibleWith($receipt->amount) === false) {
                $conflict = true;
            }
            $observed += $receipt->amount->minor;
        }
        if ($conflict || ($target !== null && $observed > $target->minor)) {
            $status = 'mismatch';
        } else {
            foreach ($linked as $receipt) {
                $allocated[$receipt->movementId] = $receipt->amount->minor;
            }
            if ($target === null) {
                $status = $linked === [] ? 'unmatched' : 'linked_receipt';
            } else {
                $remaining = $target->minor - $observed;
                $eligible = array_values(array_filter($unique, fn ($receipt) => $target->compatibleWith($receipt->amount)));
                $competing = array_values(array_filter($contested, fn ($receipt) => $target->compatibleWith($receipt->amount)));
                if ($remaining === 0) {
                    // Unexpected extra explicitly linked receipts were already rejected.
                    $status = 'matched';
                } elseif ($competing !== [] || count($eligible) > self::MAX_SUBSET_CANDIDATES) {
                    $status = 'ambiguous';
                } else {
                    $solutions = $this->exactSubsets($eligible, $remaining);
                    if (count($solutions) === 1) {
                        foreach ($solutions[0] as $receipt) {
                            $allocated[$receipt->movementId] = $receipt->amount->minor;
                        }
                        $status = 'matched';
                    } elseif (count($solutions) > 1) {
                        $status = 'ambiguous';
                    } elseif ($linked !== []) {
                        $status = 'partial';
                    } elseif ($eligible !== []) {
                        $status = 'requires_review';
                    }
                }
            }
        }
        ksort($allocated, SORT_STRING);
        $paid = array_sum($allocated);
        $residual = $target === null ? null : $target->minor - $paid;
        $due = $input->obligation->dueDate;
        $dueStatus = $due === null ? 'unknown' : ($asOf <= $due ? 'not_due' : 'past_due');
        $overdue = $dueStatus === 'past_due' && $input->coverageStatus === 'complete'
            && $residual !== null && $residual > 0 && in_array($status, ['unmatched', 'partial'], true);

        return [
            'matching_status' => $status,
            'payroll_available' => $target !== null,
            'coverage_status' => $input->coverageStatus,
            'due_status' => $dueStatus,
            'overdue' => $overdue,
            'expected_net' => $expected,
            'confirmed_payroll_net' => $target,
            'allocations_minor' => $allocated,
            'allocated_minor' => $paid,
            'allocation_currency' => $target?->currency ?? ($allocated !== [] ? $linked[0]->amount->currency : null),
            'allocation_scale' => $target?->scale ?? ($allocated !== [] ? $linked[0]->amount->scale : null),
            'residual_minor' => $residual,
            'payroll_expected_difference_minor' => $target !== null && $expected !== null && $target->compatibleWith($expected)
                ? $target->minor - $expected->minor : null,
        ];
    }

    /** At most two solutions are needed to distinguish unique from ambiguous. */
    private function exactSubsets(array $receipts, int $target): array
    {
        usort($receipts, fn ($a, $b) => strcmp($a->movementId, $b->movementId));
        $solutions = [];
        $search = function (int $index, int $remaining, array $selected) use (&$search, &$solutions, $receipts): void {
            if (count($solutions) >= 2 || $remaining < 0) {
                return;
            }
            if ($remaining === 0) {
                $solutions[] = $selected;
                return;
            }
            if ($index >= count($receipts)) {
                return;
            }
            $search($index + 1, $remaining - $receipts[$index]->amount->minor, [...$selected, $receipts[$index]]);
            $search($index + 1, $remaining, $selected);
        };
        $search(0, $target, []);

        return $solutions;
    }
}
