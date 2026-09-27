<?php

declare(strict_types=1);

namespace App\Services\Transactions;

use App\Contracts\Transaction\TransactionInterface;
use App\Models\Transaction;
use App\Models\User;
use App\Repositories\TransactionRepository;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Detects internal transfers between two of the same user's accounts and
 * flags both legs so they can be excluded from income/expense totals.
 *
 * When a bank statement is imported, a transfer between Account A and
 * Account B is recorded as two independent transactions: an outflow leg
 * on A (from_asset_id = A, to_asset_id = null) and an inflow leg on B
 * (to_asset_id = B, from_asset_id = null). This service pairs those legs
 * up by amount + date proximity, so neither is double-counted as a real
 * expense on A nor real income on B.
 *
 * Matching rules:
 *  - Only unmatched legs are considered (is_internal_transfer = false and
 *    matched_transfer_id is null). Already-matched pairs and manually
 *    entered TRANSFER transactions (which already carry both asset ids on
 *    a single row) are left untouched.
 *  - A candidate pair must have the exact same amount (compared as
 *    decimal strings to avoid float rounding issues).
 *  - A candidate pair must involve two *different* assets - an outflow
 *    and inflow on the same asset is not a transfer.
 *  - A candidate pair must fall within a +/- $windowDays date window.
 *  - When an outflow has several eligible inflow candidates (or vice
 *    versa), the closest date match wins; ties are broken by the earliest
 *    created inflow (first imported / most stable choice), then by id for
 *    full determinism.
 */
readonly class TransactionTransferMatchingService
{
    public function __construct(
        private TransactionInterface $repository = new TransactionRepository(),
        private int $windowDays = 3,
    ) {}

    /**
     * Re-scan all of the user's unmatched transactions and flag any new
     * internal-transfer pairs found. Safe to call repeatedly (e.g. after
     * every import) since already-matched transactions are skipped.
     *
     * @return int Number of transactions flagged as internal transfers
     *             (i.e. 2 per matched pair).
     */
    public function matchForUser(User $user): int
    {
        $candidates = $this->repository->findUnmatchedTransferCandidates($user);

        return $this->match($candidates);
    }

    /**
     * Match a given collection of candidate transactions (must all belong
     * to the same user). Exposed separately from matchForUser() so callers
     * that already have the relevant transactions loaded (e.g. right after
     * a batch import) don't need a second query.
     *
     * @param  Collection<int, Transaction>  $candidates
     */
    public function match(Collection $candidates): int
    {
        $outflows = $candidates->filter(
            fn (Transaction $tx) => $tx->from_asset_id && ! $tx->to_asset_id
                && ! $tx->is_internal_transfer && ! $tx->matched_transfer_id
        )->values();

        $inflows = $candidates->filter(
            fn (Transaction $tx) => $tx->to_asset_id && ! $tx->from_asset_id
                && ! $tx->is_internal_transfer && ! $tx->matched_transfer_id
        )->values();

        $matchedIds = [];
        $flagged = 0;

        foreach ($outflows as $outflow) {
            if (in_array($outflow->id, $matchedIds, true)) {
                continue;
            }

            $best = $this->findBestInflow($outflow, $inflows, $matchedIds);

            if (! $best) {
                continue;
            }

            DB::transaction(function () use ($outflow, $best): void {
                $outflow->forceFill([
                    'is_internal_transfer' => true,
                    'matched_transfer_id' => $best->id,
                ])->save();

                $best->forceFill([
                    'is_internal_transfer' => true,
                    'matched_transfer_id' => $outflow->id,
                ])->save();
            });

            $matchedIds[] = $outflow->id;
            $matchedIds[] = $best->id;
            $flagged += 2;
        }

        return $flagged;
    }

    /**
     * @param  Collection<int, Transaction>  $inflows
     * @param  array<int, string>  $matchedIds
     */
    private function findBestInflow(Transaction $outflow, Collection $inflows, array $matchedIds): ?Transaction
    {
        $best = null;
        $bestDiffDays = null;

        foreach ($inflows as $inflow) {
            if (in_array($inflow->id, $matchedIds, true)) {
                continue;
            }

            // Not a transfer if both legs sit on the same account.
            if ($inflow->to_asset_id === $outflow->from_asset_id) {
                continue;
            }

            if (! $this->sameAmount($outflow->amount, $inflow->amount)) {
                continue;
            }

            $diffDays = abs(
                Carbon::parse($outflow->date)->diffInDays(Carbon::parse($inflow->date))
            );

            if ($diffDays > $this->windowDays) {
                continue;
            }

            $isBetter = $best === null
                || $diffDays < $bestDiffDays
                || ($diffDays === $bestDiffDays && $inflow->created_at->lt($best->created_at))
                || ($diffDays === $bestDiffDays && $inflow->created_at->eq($best->created_at) && $inflow->id < $best->id);

            if ($isBetter) {
                $best = $inflow;
                $bestDiffDays = $diffDays;
            }
        }

        return $best;
    }

    private function sameAmount(mixed $a, mixed $b): bool
    {
        // Amounts are cast to decimal:2 strings by the model; compare as
        // strings via bccomp to avoid float precision pitfalls.
        return bccomp((string) $a, (string) $b, 2) === 0;
    }
}
