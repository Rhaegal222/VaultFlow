<?php

declare(strict_types=1);

namespace App\Contracts\Transaction;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Contract for the Transaction module's repository (STD-008 §4.5).
 * TransactionRepository is the only layer allowed to use Eloquent/Query
 * Builder for transactions.
 */
interface TransactionInterface
{
    public function getPaginated(
        User $user,
        int $perPage = 50,
        ?string $type = null,
        bool $excludeTransfers = false
    ): LengthAwarePaginator;

    /**
     * @param  string[]  $types
     * @return Collection<int, Transaction>
     */
    public function getSince(User $user, Carbon $since, array $types = []): Collection;

    public function create(array $data): Transaction;

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return \Illuminate\Support\Collection<int, Transaction>
     */
    public function createMany(array $rows): \Illuminate\Support\Collection;

    /** Return existing owned rows in receipt order, without recreating missing rows.
     * @param list<string> $ids
     * @return \Illuminate\Support\Collection<int, Transaction>
     */
    public function findOwnedByIds(User $user, array $ids): \Illuminate\Support\Collection;

    public function update(Transaction $transaction, array $data): Transaction;

    public function delete(Transaction $transaction): void;

    /**
     * @return Collection<int, Transaction>
     */
    public function findUnmatchedTransferCandidates(User $user): Collection;
}
