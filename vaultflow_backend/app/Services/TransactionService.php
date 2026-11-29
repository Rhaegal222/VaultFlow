<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Transaction\TransactionInterface;
use App\Data\Transactions\TransactionData;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Transactions\TransactionTransferMatchingService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class TransactionService
{
    public function __construct(
        protected TransactionInterface $repository,
        protected TransactionTransferMatchingService $transferMatcher
    ) {}

    public function getPaginated(
        User $user,
        int $perPage = 50,
        ?string $type = null,
        bool $excludeTransfers = false
    ): LengthAwarePaginator {
        return $this->repository->getPaginated($user, $perPage, $type, $excludeTransfers);
    }

    public function create(User $user, TransactionData $data): Transaction
    {
        $attributes = array_merge($data->toArray(), ['user_id' => $user->id]);

        // Potential Domain logic: Update asset balances (deferred to Observer or Event)

        return $this->repository->create($attributes);
    }

    /**
     * Persist a batch of imported transactions (e.g. from a parsed CSV bank
     * export) and run internal-transfer matching over the user's full
     * unmatched history so a transfer imported today can still be paired
     * with the other leg imported last week.
     *
     * @param  TransactionData[]  $items
     * @return array{transactions: Collection<int, Transaction>, matched_count: int}
     */
    public function importBatch(User $user, array $items): array
    {
        $rows = array_map(
            fn (TransactionData $data) => array_merge($data->toArray(), ['user_id' => $user->id]),
            $items
        );

        $created = $this->repository->createMany($rows);

        $matchedCount = $this->transferMatcher->matchForUser($user);

        // Refresh the just-created rows so callers see any flags applied by
        // the matcher above (it may have paired a brand new transaction
        // with another brand new transaction from this same batch).
        $created = $created->map(fn (Transaction $tx) => $tx->refresh());

        return [
            'transactions' => $created,
            'matched_count' => $matchedCount,
        ];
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
