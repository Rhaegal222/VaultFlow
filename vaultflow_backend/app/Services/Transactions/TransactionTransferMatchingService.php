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
use App\Services\Reconciliation\TransferWindowRegistry;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Non-authoritative legacy flag adapter. P2 staging and P3 ledger are separate. */
readonly class TransactionTransferMatchingService
{
    public function __construct(
        private TransactionInterface $repository = new TransactionRepository(),
        private ?int $windowDays = null,
    ) {}

    public function matchForUser(User $user): int
    {
        return $this->matchWithBoundary($user, null);
    }

    /** Retain the caller's root transaction; never authorize inside a savepoint. */
    public function matchForAuthenticatedImport(User $user, \Closure $reauthorize): int
    {
        $db = DB::connection();
        if ($db->getDriverName() !== 'pgsql' || $db->transactionLevel() !== 1
            || !$db->getPdo()->inTransaction() || $user->getConnection() !== $db
            || (new Transaction())->getConnection() !== $db || (new Asset())->getConnection() !== $db) {
            throw new \LogicException('Retained import matching requires the owning transaction.');
        }

        return $this->matchWithBoundary($user, $reauthorize);
    }

    private function matchWithBoundary(User $user, ?\Closure $reauthorize): int
    {
        $match = function () use ($user, $reauthorize): int {
            $ownerId = (int) $user->getKey();
            User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            $window = (new TransferWindowRegistry())->current($user)['window_days'];
            if ($this->windowDays !== null && $this->windowDays !== $window) {
                throw new InvalidArgumentException('Legacy matcher cannot override the configured transfer window.');
            }
            $policy = new TransferMatchingPolicy($window);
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
            // A historical inbound-only link also reserves its target against
            // automatic reuse, even if the referencing row is otherwise ineligible.
            $inbound = Transaction::query()->whereIn('matched_transfer_id', $rows->pluck('id'))
                ->pluck('matched_transfer_id')->flip();
            // Keep quarantined legs in the candidate universe: removing them
            // could incorrectly turn an ambiguous candidate into a unique match.
            $quarantined = DB::table('legacy_transfer_quarantine')->where('user_id', $ownerId)
                ->whereIn('movement_id', $rows->pluck('id'))->pluck('movement_id')->flip();
            $assetIds = $rows->flatMap(fn ($row) => [$row->from_asset_id, $row->to_asset_id])->filter()->unique()->values();
            $owned = Asset::query()->where('user_id', $ownerId)->whereIn('id', $assetIds)
                ->orderBy('id')->lockForUpdate()->pluck('id')->flip();
            // The historical row and account locks can outlast the first
            // import authorization. Revalidate at the actual retained boundary.
            $reauthorize?->__invoke();
            $legs = $unknown = $byId = $legById = [];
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
                $legById[$leg->id] = $leg;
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
                if ($a->is_internal_transfer || $b->is_internal_transfer || $a->matched_transfer_id || $b->matched_transfer_id
                    || isset($inbound[$a->id]) || isset($inbound[$b->id])
                    || isset($quarantined[$a->id]) || isset($quarantined[$b->id])) {
                    continue;
                }
                $other = $legById[$decision->matchedId] ?? null;
                if ($other === null || $this->uncertain($leg, $unknown, $window) || $this->uncertain($other, $unknown, $window)) {
                    continue;
                }
                // Recheck after the bounded policy evaluation, and between
                // writes. Any denial propagates to the import's outer rollback.
                $reauthorize?->__invoke();
                $a->forceFill(['is_internal_transfer' => true, 'matched_transfer_id' => $b->id])->save();
                $reauthorize?->__invoke();
                $b->forceFill(['is_internal_transfer' => true, 'matched_transfer_id' => $a->id])->save();
                $flagged += 2;
            }

            return $flagged;
        };

        // Preserve the original transaction/retry contract for trusted callers.
        // Authenticated import already owns the transaction and cannot retry it.
        return $reauthorize === null ? DB::transaction($match, 3) : $match();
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
        // Never derive authority from a mutable in-memory model attribute.
        $ids = $candidates->map(fn (Transaction $row) => $row->getRawOriginal('id'))->unique()->values();
        if ($ids->count() > TransferMatchingPolicy::MAX_LEGS) {
            throw new InvalidArgumentException('Transaction scope exceeds supported limit.');
        }
        $persisted = Transaction::query()->whereIn('id', $ids)->get(['id', 'user_id']);
        if ($persisted->count() !== $ids->count()) {
            throw new InvalidArgumentException('Persisted transaction scope required.');
        }
        $owners = $persisted->pluck('user_id')->unique()->values();
        if ($owners->count() !== 1) {
            throw new InvalidArgumentException('Single owner scope required.');
        }

        return $this->matchForUser(User::query()->findOrFail($owners->first()));
    }

    /** @param list<TransferLeg> $unknown */
    private function uncertain(TransferLeg $leg, array $unknown, int $windowDays): bool
    {
        foreach ($unknown as $candidate) {
            if ($leg->accountId !== $candidate->accountId
                && ($leg->amount->minor > 0) !== ($candidate->amount->minor > 0)
                && abs($leg->amount->minor + $candidate->amount->minor) <= 1
                && DateRange::date($leg->bookedOn)->diff(DateRange::date($candidate->bookedOn))->days <= $windowDays) {
                return true;
            }
        }

        return false;
    }
}
