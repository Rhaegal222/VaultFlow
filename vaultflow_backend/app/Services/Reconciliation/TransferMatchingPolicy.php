<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\DateRange;
use App\Data\Reconciliation\TransferLeg;
use App\Data\Reconciliation\TransferMatchDecision;
use App\Enums\ReconciliationStatus;
use InvalidArgumentException;

/** CON-02: deterministic candidate policy; persistence must lock and recheck the complete eligible scope. */
final readonly class TransferMatchingPolicy
{
    public const VERSION = '1';
    public const MAX_LEGS = 10000;
    public const MAX_WINDOW_DAYS = 366;

    public function __construct(private int $windowDays = 3)
    {
        if ($windowDays < 0 || $windowDays > self::MAX_WINDOW_DAYS) {
            throw new InvalidArgumentException('Unsupported transfer search window.');
        }
    }

    public function windowDays(): int
    {
        return $this->windowDays;
    }

    /** @param list<TransferLeg> $legs
     * @return array<string, TransferMatchDecision> keyed by unique stable leg ID
     */
    public function evaluate(int $ownerId, array $legs): array
    {
        if ($ownerId < 1 || count($legs) > self::MAX_LEGS) {
            throw new InvalidArgumentException('Invalid transfer search scope or limit.');
        }
        $byId = [];
        foreach ($legs as $leg) {
            if (! $leg instanceof TransferLeg || $leg->ownerId !== $ownerId || isset($byId[$leg->id])) {
                throw new InvalidArgumentException('Invalid or duplicate transfer leg scope.');
            }
            $byId[$leg->id] = $leg;
        }
        ksort($byId, SORT_STRING);

        // Group by exact amount/currency/scale/date and account; avoid scanning same-account rows.
        $index = [];
        foreach ($byId as $leg) {
            if ($leg->eligible) {
                $index[$this->key($leg, $leg->amount->minor, $leg->bookedOn)][$leg->accountId][] = $leg->id;
            }
        }

        $candidates = [];
        foreach ($byId as $leg) {
            $candidates[$leg->id] = $leg->eligible ? $this->candidates($leg, $index) : [];
        }
        $decisions = [];
        foreach ($byId as $leg) {
            $ids = $candidates[$leg->id];
            if ($ids === []) {
                $decision = new TransferMatchDecision(ReconciliationStatus::Unreconciled, []);
            } elseif (count($ids) > 1 || count($candidates[$ids[0]]) > 1) {
                $decision = new TransferMatchDecision(ReconciliationStatus::Ambiguous, $ids);
            } else {
                $other = $byId[$ids[0]];
                $residual = $leg->amount->minor + $other->amount->minor;
                if ($candidates[$other->id] !== [$leg->id] || $residual !== 0) {
                    $decision = new TransferMatchDecision(ReconciliationStatus::RequiresReview, $ids, null, $residual);
                } else {
                    $decision = new TransferMatchDecision(ReconciliationStatus::Reconciled, $ids, $other->id, 0);
                }
            }
            $decisions[$leg->id] = $decision;
        }

        return $decisions;
    }

    /** @return list<string> at most two distinct representative candidates */
    private function candidates(TransferLeg $leg, array $index): array
    {
        $ids = [];
        $date = DateRange::date($leg->bookedOn)->modify('-'.$this->windowDays.' days');
        $opposite = -$leg->amount->minor;
        for ($day = 0; $day <= 2 * $this->windowDays; $day++, $date = $date->modify('+1 day')) {
            foreach ([$opposite - 1, $opposite, $opposite + 1] as $amount) {
                // Zero and same-sign entries are not candidates.
                if ($amount === 0 || ($amount > 0) === ($leg->amount->minor > 0)) {
                    continue;
                }
                $groups = $index[$this->key($leg, $amount, $date->format('Y-m-d'))] ?? [];
                foreach ($groups as $account => $rows) {
                    if ((string) $account === $leg->accountId) {
                        continue;
                    }
                    foreach ($rows as $id) {
                        $ids[] = $id;
                        if (count($ids) === 2) {
                            return $ids;
                        }
                    }
                }
            }
        }

        return $ids;
    }

    private function key(TransferLeg $leg, int $minor, string $date): string
    {
        return $leg->amount->currency.'|'.$leg->amount->scale.'|'.$minor.'|'.$date;
    }
}
