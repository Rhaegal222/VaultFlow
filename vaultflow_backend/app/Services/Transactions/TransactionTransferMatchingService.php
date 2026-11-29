<?php

declare(strict_types=1);

namespace App\Services\Transactions;

use App\Contracts\Transaction\TransactionInterface;
use App\Data\Reconciliation\DateRange;
use App\Data\Reconciliation\MinorAmount;
use App\Data\Reconciliation\TransferLeg;
use App\Enums\ReconciliationStatus;
use App\Models\Asset;
use App\Models\Transaction;
use App\Models\User;
use App\Repositories\TransactionRepository;
use App\Services\Documents\ExactMoney;
use App\Services\Reconciliation\TransferMatchingPolicy;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Non-authoritative legacy flag adapter. P2 staging and P3 ledger are separate. */
readonly class TransactionTransferMatchingService
{
    public function __construct(
        private TransactionInterface $repository = new TransactionRepository(),
        private int $windowDays = 3,
    ) {}

    public function matchForUser(User $user): int
    {
        $policy = new TransferMatchingPolicy($this->windowDays);

        return DB::transaction(function () use ($user, $policy): int {
            $ownerId = (int) $user->getKey();
            User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            $rows = Transaction::query()->where('user_id', $ownerId)
                ->whereIn('type', ['INCOME', 'EXPENSE'])
                ->where(function ($query) {
                    $query->where(function ($q) {
                        $q->whereNotNull('from_asset_id')->whereNull('to_asset_id');
                    })->orWhere(function ($q) {
                        $q->whereNotNull('to_asset_id')->whereNull('from_asset_id');
                    });
                })->orderBy('id')->limit(TransferMatchingPolicy::MAX_LEGS + 1)->lockForUpdate()->get();
            if ($rows->count() > TransferMatchingPolicy::MAX_LEGS) {
                return 0;
            }
            $assetIds = $rows->flatMap(fn ($row) => [$row->from_asset_id, $row->to_asset_id])->filter()->unique()->values();
            $owned = Asset::query()->where('user_id', $ownerId)->whereIn('id', $assetIds)
                ->orderBy('id')->lockForUpdate()->pluck('id')->flip();
            $legs = $unknown = $byId = [];
            foreach ($rows as $row) {
                $out = $row->type === 'EXPENSE' && $row->from_asset_id !== null && $row->to_asset_id === null;
                $in = $row->type === 'INCOME' && $row->to_asset_id !== null && $row->from_asset_id === null;
                $account = $out ? $row->from_asset_id : $row->to_asset_id;
                if ((! $out && ! $in) || ! isset($owned[$account])) {
                    continue;
                }
                try {
                    $minor = ExactMoney::parse((string) $row->amount, '.');
                } catch (InvalidArgumentException) {
                    // Unsupported magnitude/precision: do not certify a partial search.
                    return 0;
                }
                if ($minor <= 0) {
                    continue;
                }
                $leg = new TransferLeg($ownerId, $row->id, $account, $row->date->format('Y-m-d'),
                    new MinorAmount($out ? -$minor : $minor, 'EUR', 2));
                if ($row->currency !== 'EUR') {
                    // No currency is inferred. This descriptor is only used to
                    // detect whether an unqualified row could prevent uniqueness.
                    $unknown[] = $leg;
                    continue;
                }
                $legs[] = $leg;
                $byId[$row->id] = $row;
            }
            $decisions = $policy->evaluate($ownerId, $legs);
            $flagged = 0;
            foreach ($legs as $leg) {
                if ($leg->amount->minor >= 0) {
                    continue;
                }
                $decision = $decisions[$leg->id];
                if ($decision->status !== ReconciliationStatus::Reconciled || $decision->matchedId === null) {
                    continue;
                }
                $a = $byId[$leg->id];
                $b = $byId[$decision->matchedId];
                if ($a->is_internal_transfer || $b->is_internal_transfer || $a->matched_transfer_id || $b->matched_transfer_id) {
                    continue;
                }
                $other = null;
                foreach ($legs as $candidate) {
                    if ($candidate->id === $decision->matchedId) {
                        $other = $candidate;
                        break;
                    }
                }
                if ($other === null || $this->uncertain($leg, $unknown) || $this->uncertain($other, $unknown)) {
                    continue;
                }
                $a->forceFill(['is_internal_transfer' => true, 'matched_transfer_id' => $b->id])->save();
                $b->forceFill(['is_internal_transfer' => true, 'matched_transfer_id' => $a->id])->save();
                $flagged += 2;
            }

            return $flagged;
        }, 3);
    }

    /** Caller collection is a hint only; never use a subset to prove uniqueness. */
    public function match(Collection $candidates): int
    {
        if ($candidates->isEmpty()) {
            return 0;
        }
        foreach ($candidates as $candidate) {
            if (! $candidate instanceof Transaction || ! $candidate->exists) {
                throw new InvalidArgumentException('Persisted transaction scope required.');
            }
        }
        $owners = $candidates->pluck('user_id')->unique()->values();
        if ($owners->count() !== 1) {
            throw new InvalidArgumentException('Single owner scope required.');
        }

        return $this->matchForUser(User::query()->findOrFail($owners->first()));
    }

    /** @param list<TransferLeg> $unknown */
    private function uncertain(TransferLeg $leg, array $unknown): bool
    {
        foreach ($unknown as $candidate) {
            if ($leg->accountId !== $candidate->accountId
                && ($leg->amount->minor > 0) !== ($candidate->amount->minor > 0)
                && abs($leg->amount->minor + $candidate->amount->minor) <= 1
                && DateRange::date($leg->bookedOn)->diff(DateRange::date($candidate->bookedOn))->days <= $this->windowDays) {
                return true;
            }
        }

        return false;
    }
}
