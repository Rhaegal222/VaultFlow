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
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
        if ($items === [] || ! array_is_list($items) || count($items) > 1000) {
            throw ValidationException::withMessages(['transactions' => 'A bounded non-empty batch is required.']);
        }

        return DB::transaction(function () use ($user, $items): array {
            User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $rows = array_map(
                fn (TransactionData $data) => array_merge($data->toArray(), ['user_id' => $user->id]),
                $items
            );
            $created = $this->repository->createMany($rows);
            $matchedCount = $this->transferMatcher->matchForUser($user);

            return [
                'transactions' => $created->map(fn (Transaction $tx) => $tx->refresh()),
                'matched_count' => $matchedCount,
            ];
        }, 3);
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
