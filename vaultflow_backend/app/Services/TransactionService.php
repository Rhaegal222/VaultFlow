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
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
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

    /** Current owner-scoped state, not a historical or posting decision. */
    public function detail(User $owner, string $id): Transaction
    {
        return DB::transaction(function () use ($owner, $id): Transaction {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $row = $this->repository->findOwnedByIds($owner, [$id])->first();
            abort_if($row === null, 404);
            return $row;
        }, 3);
    }

    public function create(User $user, TransactionData $data): Transaction
    {
        $attributes = array_merge($data->toArray(), ['user_id' => $user->id]);

        // Potential Domain logic: Update asset balances (deferred to Observer or Event)

        return DB::transaction(function () use ($user, $attributes): Transaction {
            $created = $this->repository->create($attributes);
            return $this->detail($user, $created->id);
        }, 3);
    }

    /**
     * Persist a batch of imported transactions (e.g. from a parsed CSV bank
     * export) and run internal-transfer matching over the user's full
     * unmatched history so a transfer imported today can still be paired
     * with the other leg imported last week.
     *
     * @param  TransactionData[]  $items
     * @return array{transactions: Collection<int, Transaction>, matched_count: int, replayed: bool}
     */
    public function importBatch(User $user, array $items, ?string $operationId = null): array
    {
        // Existing trusted internal callers retain their domain contract.
        return $this->runImportBatch($user, $items, $operationId, null);
    }

    /** The public HTTP path cannot opt out of credential revalidation. */
    public function importAuthenticatedBatch(User $user, array $items, ?string $operationId,
        #[\SensitiveParameter] string $bearer): array
    {
        $db = DB::connection();
        if ($db->getDriverName() !== 'pgsql' || $db->transactionLevel() !== 0
            || $db->getPdo()->inTransaction() || (new \App\Models\Asset())->getConnection() !== $db
            || (new Transaction())->getConnection() !== $db) {
            throw new \LogicException('Authenticated import requires an owning PostgreSQL transaction.');
        }
        $pdo = $db->getPdo();
        $guard = app(\App\Services\Auth\RetainedFinancialCredential::class);
        return $this->runImportBatch($user, $items, $operationId,
            function () use ($guard, $user, $bearer, $db, $pdo): void {
                if (DB::connection() !== $db || $db->getPdo() !== $pdo) {
                    throw new \LogicException('Authenticated import connection changed.');
                }
                $guard->authorize($user, $bearer);
            });
    }

    private function runImportBatch(User $user, array $items, ?string $operationId, ?\Closure $reauthorize): array
    {
        if ($items === [] || ! array_is_list($items) || count($items) > 1000) {
            throw ValidationException::withMessages(['transactions' => 'A bounded non-empty batch is required.']);
        }

        if ($operationId !== null && ! Str::isUuid($operationId)) {
            throw ValidationException::withMessages(['operation_id' => 'A valid import operation UUID is required.']);
        }
        $operationId = $operationId === null ? null : strtolower($operationId);

        return DB::transaction(function () use ($user, $items, $operationId, $reauthorize): array {
            if ($reauthorize === null) {
                User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            } else {
                // The credential guard acquires the canonical owner lock and
                // denies a deleted owner without a resource-specific response.
                $reauthorize();
            }
            $rows = array_map(
                fn (TransactionData $data) => array_merge($data->toArray(), ['user_id' => $user->id]),
                $items
            );
            // Bind retries to the normalized legacy DTO sequence, not a financial identity.
            $digest = hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
            if ($operationId !== null) {
                $prior = DB::table('legacy_transaction_import_receipts')->where('user_id', $user->getKey())
                    ->where('operation_id', $operationId)->first();
                if ($prior !== null) {
                    $receipt = json_decode(Crypt::decryptString($prior->encrypted_receipt), true, 512, JSON_THROW_ON_ERROR);
                    if (! hash_equals($receipt['digest'], $digest)) {
                        $this->importConflict();
                    }
                    $existing = $this->repository->findOwnedByIds($user, $receipt['ids']);
                    if ($existing->count() !== count($receipt['ids'])) {
                        // A deleted historical row must never be recreated by replay.
                        $this->importConflict();
                    }

                    $reauthorize?->__invoke();
                    return ['transactions' => $existing, 'matched_count' => $receipt['matched_count'], 'replayed' => true];
                }
            }

            if ($reauthorize !== null) {
                // Acquire the complete owned account scope before the final
                // pre-write credential check. The repository still owns
                // validation, persistence and all legacy domain rules.
                $ids = array_values(array_unique(array_filter(array_merge(
                    array_column($rows, 'from_asset_id'), array_column($rows, 'to_asset_id')),
                    static fn ($id) => $id !== null)));
                if ($ids !== []) {
                    \App\Models\Asset::query()->where('user_id', $user->getKey())->whereIn('id', $ids)
                        ->orderBy('id')->lockForUpdate()->get(['id']);
                }
                $reauthorize();
            }
            $created = $this->repository->createMany($rows);
            $matchedCount = $reauthorize === null
                ? $this->transferMatcher->matchForUser($user)
                : $this->transferMatcher->matchForAuthenticatedImport($user, $reauthorize);

            if ($operationId !== null) {
                DB::table('legacy_transaction_import_receipts')->insert([
                    'user_id' => $user->getKey(), 'operation_id' => $operationId,
                    'encrypted_receipt' => Crypt::encryptString(json_encode([
                        'digest' => $digest, 'ids' => $created->pluck('id')->all(), 'matched_count' => $matchedCount,
                    ], JSON_THROW_ON_ERROR)), 'created_at' => now(),
                ]);
            }

            $current = $this->repository->findOwnedByIds($user, $created->pluck('id')->all());
            if ($current->count() !== $created->count()) {
                $this->importConflict();
            }

            // Roll back the entire batch and receipt if expiry occurred while
            // waiting for an owned asset or completing the command.
            $reauthorize?->__invoke();
            return [
                'transactions' => $current,
                'matched_count' => $matchedCount,
                'replayed' => false,
            ];
        }, $reauthorize === null ? 3 : 1);
    }

    private function importConflict(): never
    {
        throw ValidationException::withMessages(['operation_id' => 'The import operation conflicts with its existing receipt.']);
    }

    public function update(Transaction $transaction, TransactionData $data): Transaction
    {
        return DB::transaction(function () use ($transaction, $data): Transaction {
            $updated = $this->repository->update($transaction, $data->toArray());
            return $this->detail(User::query()->findOrFail($updated->user_id), $updated->id);
        }, 3);
    }

    /** Legacy field-presence update; not a canonical economic command. */
    public function updatePartial(Transaction $transaction, array $attributes): Transaction
    {
        $allowed = ['date', 'value_date', 'amount', 'currency', 'type', 'description',
            'category_id', 'from_asset_id', 'to_asset_id', 'is_reconciled', 'import_source', 'import_ref', 'notes'];
        if (array_diff(array_keys($attributes), $allowed) !== []) {
            throw ValidationException::withMessages(['transaction' => 'Unsupported transaction update field.']);
        }

        return DB::transaction(function () use ($transaction, $attributes): Transaction {
            $updated = $this->repository->update($transaction, $attributes);

            return $this->detail(User::query()->findOrFail($updated->user_id), $updated->id);
        }, 3);
    }

    public function delete(Transaction $transaction): void
    {
        $this->repository->delete($transaction);
    }
}
