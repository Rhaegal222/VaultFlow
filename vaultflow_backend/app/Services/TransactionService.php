<?php

namespace App\Services;

use App\Data\Transactions\TransactionData;
use App\Models\Transaction;
use App\Models\User;
use App\Repositories\TransactionRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TransactionService
{
    public function __construct(
        protected TransactionRepository $repository
    ) {}

    public function getPaginated(User $user, int $perPage = 50, ?string $type = null): LengthAwarePaginator
    {
        return $this->repository->getPaginated($user, $perPage, $type);
    }

    public function create(User $user, TransactionData $data): Transaction
    {
        $attributes = array_merge($data->toArray(), ['user_id' => $user->id]);

        // Potential Domain logic: Update asset balances (deferred to Observer or Event)

        return $this->repository->create($attributes);
    }

    public function update(Transaction $transaction, TransactionData $data): Transaction
    {
        return $this->repository->update($transaction, $data->toArray());
    }

    public function delete(Transaction $transaction): void
    {
        $this->repository->delete($transaction);
    }
}
