<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Transaction\TransactionInterface;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class TransactionRepository implements TransactionInterface
{
    public function getPaginated(
        User $user,
        int $perPage = 50,
        ?string $type = null,
        bool $excludeTransfers = false
    ): LengthAwarePaginator {
        $query = $user->transactions()->latest('date');

        if ($type) {
            $query->where('type', $type);
        }

        if ($excludeTransfers) {
            $query->where('is_internal_transfer', false);
        }

        return $query->paginate($perPage);
    }

    /**
     * Get all of a user's transactions dated on or after $since, optionally
     * restricted to a set of transaction types, newest first. Unpaginated —
     * intended for report/export use cases that need the full period.
     *
     * @param  string[]  $types
     * @return Collection<int, Transaction>
     */
    public function getSince(User $user, Carbon $since, array $types = []): Collection
    {
        $query = $user->transactions()
            ->where('date', '>=', $since)
            ->latest('date');

        if (! empty($types)) {
            $query->whereIn('type', $types);
        }

        return $query->get();
    }

    public function create(array $data): Transaction
    {
        return Transaction::create($data);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return \Illuminate\Support\Collection<int, Transaction>
     */
    public function createMany(array $rows): \Illuminate\Support\Collection
    {
        return collect($rows)->map(fn (array $row) => Transaction::create($row));
    }

    public function update(Transaction $transaction, array $data): Transaction
    {
        $transaction->update($data);
        return $transaction->refresh();
    }

    public function delete(Transaction $transaction): void
    {
        $transaction->delete();
    }

    /**
     * Find the user's unmatched transaction legs that are eligible to be
     * paired as an internal transfer by TransactionTransferMatchingService:
     * rows with is_internal_transfer = false and no matched_transfer_id
     * assigned yet (manually entered TRANSFER rows and already-matched
     * pairs are excluded by these same conditions).
     *
     * Ordered by date then created_at so the matcher can resolve ties
     * deterministically (earliest imported / most stable candidate wins);
     * amount, asset and date-window comparisons are done in-memory by the
     * matcher itself since they require pairwise comparison, not a single
     * filter predicate.
     *
     * @return Collection<int, Transaction>
     */
    public function findUnmatchedTransferCandidates(User $user): Collection
    {
        return Transaction::query()
            ->where('user_id', $user->id)
            ->where('is_internal_transfer', false)
            ->whereNull('matched_transfer_id')
            ->orderBy('date')
            ->orderBy('created_at')
            ->get();
    }
}
