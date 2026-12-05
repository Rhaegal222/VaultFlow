<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Transaction\TransactionInterface;
use App\Models\Asset;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Transactions\LegacyCashFlowState;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionRepository implements TransactionInterface
{
    public function getPaginated(
        User $user,
        int $perPage = 50,
        ?string $type = null,
        bool $excludeTransfers = false
    ): LengthAwarePaginator {
        $query = $user->transactions()->select('transactions.*')
            ->selectRaw(LegacyCashFlowState::expression().' AS legacy_cash_flow_state')
            ->latest('date')->orderBy('id');

        if ($type) {
            $query->where('type', $type);
        }

        if ($excludeTransfers) {
            $query->whereRaw('NOT '.LegacyCashFlowState::TRANSFER_EVIDENCE);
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
        return DB::transaction(function () use ($data): Transaction {
            $owner = User::query()->whereKey($data['user_id'] ?? null)->lockForUpdate()->firstOrFail();
            $this->validateAssets((int) $owner->getKey(), $data);

            return Transaction::create($data);
        }, 3);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return \Illuminate\Support\Collection<int, Transaction>
     */
    public function createMany(array $rows): \Illuminate\Support\Collection
    {
        if ($rows === []) {
            return collect();
        }
        $owners = array_unique(array_column($rows, 'user_id'));
        if (count($owners) !== 1 || count($rows) > 1000) {
            $this->fail();
        }

        return DB::transaction(function () use ($rows): \Illuminate\Support\Collection {
            $owner = User::query()->whereKey($rows[0]['user_id'] ?? null)->lockForUpdate()->firstOrFail();
            foreach ($rows as $row) {
                if ((string) ($row['user_id'] ?? '') !== (string) $owner->getKey()) {
                    $this->fail();
                }
                $this->validateAssets((int) $owner->getKey(), $row);
            }

            return collect($rows)->map(fn (array $row) => Transaction::create($row));
        }, 3);
    }

    public function findOwnedByIds(User $user, array $ids): \Illuminate\Support\Collection
    {
        if (count($ids) > 1000 || count(array_unique($ids)) !== count($ids)) {
            $this->fail();
        }
        $rows = Transaction::query()->select('transactions.*')
            ->selectRaw(LegacyCashFlowState::expression().' AS legacy_cash_flow_state')
            ->where('user_id', $user->getKey())->whereIn('id', $ids)
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        return collect($ids)->map(fn (string $id) => $rows->get($id))->filter()->values();
    }

    public function update(Transaction $transaction, array $data): Transaction
    {
        return DB::transaction(function () use ($transaction, $data): Transaction {
            $row = $this->lockMutable($transaction);
            foreach (['id', 'user_id', 'matched_transfer_id', 'is_internal_transfer'] as $field) {
                if (array_key_exists($field, $data)) {
                    $this->fail();
                }
            }
            // Validate both effective legs, including omitted persisted references.
            // lockMutable already retains the owner lock; never trust stale models.
            $effective = array_replace([
                'from_asset_id' => $row->from_asset_id,
                'to_asset_id' => $row->to_asset_id,
            ], $data);
            $this->validateAssets((int) $row->user_id, $effective);
            if ($data !== []) {
                $row->update($data);
            }

            return $row->refresh();
        }, 3);
    }

    public function delete(Transaction $transaction): void
    {
        DB::transaction(function () use ($transaction): void {
            $this->lockMutable($transaction)->delete();
        }, 3);
    }

    /** Existing legacy links are not canonical decisions. Never silently break them. */
    private function lockMutable(Transaction $transaction): Transaction
    {
        $id = $transaction->getRawOriginal('id');
        $ownerId = $transaction->getRawOriginal('user_id');
        User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
        $row = Transaction::query()->where('user_id', $ownerId)->whereKey($id)->lockForUpdate()->firstOrFail();
        // An inbound one-sided reference is also unsafe, including corrupt foreign links.
        if ($row->matched_transfer_id !== null || $row->is_internal_transfer
            || Transaction::query()->where('matched_transfer_id', $row->id)->exists()) {
            throw ValidationException::withMessages(['transaction' => 'Linked legacy transfers require explicit review before modification or deletion.']);
        }

        return $row;
    }

    private function validateAssets(int $ownerId, array $data): void
    {
        $ids = array_values(array_unique(array_filter([$data['from_asset_id'] ?? null, $data['to_asset_id'] ?? null], fn ($id) => $id !== null)));
        if ($ids !== [] && Asset::query()->where('user_id', $ownerId)->whereIn('id', $ids)
            ->orderBy('id')->lockForUpdate()->pluck('id')->count() !== count($ids)) {
            $this->fail();
        }
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['transaction' => 'A consistent owned legacy transaction scope is required.']);
    }

    /**
     * Find the user's unmatched transaction legs that are eligible to be
     * paired as an internal transfer by TransactionTransferMatchingService:
     * rows with is_internal_transfer = false and no matched_transfer_id
     * assigned yet (manually entered TRANSFER rows and already-matched
     * pairs are excluded by these same conditions).
     *
     * Compatibility query only; it is not sufficient to prove reciprocal
     * uniqueness. The canonical policy also considers already-linked and
     * competing rows. Ordering is for presentation, never a tie-break.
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
