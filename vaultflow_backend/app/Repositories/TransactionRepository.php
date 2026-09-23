<?php

namespace App\Repositories;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TransactionRepository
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
}
