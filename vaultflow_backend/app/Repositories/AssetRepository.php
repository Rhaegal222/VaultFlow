<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Asset\AssetInterface;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Transaction;

class AssetRepository implements AssetInterface
{
    public function getAll(User $user): Collection
    {
        return $user->assets()->latest()->get();
    }

    public function create(array $data): Asset
    {
        return Asset::create($data);
    }

    public function update(Asset $asset, array $data): Asset
    {
        return DB::transaction(function () use ($asset, $data): Asset {
            // Same order as canonical posting/enrollment and legacy deletion.
            // Re-read the owned row; do not merge omitted fields from a stale DTO.
            $ownerId = $asset->getRawOriginal('user_id');
            User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            $current = Asset::query()->where('user_id', $ownerId)
                ->whereKey($asset->getRawOriginal('id'))->lockForUpdate()->firstOrFail();
            if (array_key_exists('user_id', $data) || array_key_exists('id', $data)) {
                throw ValidationException::withMessages(['asset' => 'Asset identity cannot be changed.']);
            }
            if ($data !== []) {
                $current->fill($data);
                // The enrolled ledger is the sole economic authority. Hold
                // incompatible legacy changes until a reviewed typed command
                // exists; metadata and unchanged echoed fields are permitted.
                if ($current->isDirty(['balance', 'type', 'crypto_config'])
                    && $this->hasAccountingReference($current, 'ledger_accounts')) {
                    throw ValidationException::withMessages([
                        'asset' => 'An enrolled account requires a reviewed canonical economic command.',
                    ]);
                }
                $current->save();
            }

            return $current->refresh();
        }, 3);
    }

    public function delete(Asset $asset): void
    {
        DB::transaction(function () use ($asset): void {
            $ownerId = $asset->getRawOriginal('user_id');
            User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            $current = Asset::query()->where('user_id', $ownerId)
                ->whereKey($asset->getRawOriginal('id'))->lockForUpdate()->firstOrFail();
            // Explicit API-level rejection before the existing restrictive
            // foreign keys; retain every original reference. No cascade or
            // archival policy is introduced by this preflight.
            foreach (['ledger_accounts', 'statement_imports', 'observation_streams'] as $table) {
                if ($this->hasAccountingReference($current, $table)) {
                    throw ValidationException::withMessages([
                        'asset' => 'Referenced accounting evidence prevents asset deletion.',
                    ]);
                }
            }
            $protected = Transaction::query()
                ->where(fn ($q) => $q->where('from_asset_id', $current->id)->orWhere('to_asset_id', $current->id))
                ->where(fn ($q) => $q->where('is_internal_transfer', true)->orWhereNotNull('matched_transfer_id')
                    ->orWhereExists(fn ($inbound) => $inbound->selectRaw('1')->from('transactions as referencing')
                        ->whereColumn('referencing.matched_transfer_id', 'transactions.id')))
                ->exists();
            if ($protected) {
                throw ValidationException::withMessages(['asset' => 'Linked legacy transfers require explicit review before asset deletion.']);
            }
            $current->delete();
        }, 3);
    }

    /** Called under the retained owner and asset locks only. */
    private function hasAccountingReference(Asset $asset, string $table): bool
    {
        return DB::table($table)->where('user_id', $asset->user_id)
            ->where('asset_id', $asset->id)->exists();
    }

    /**
     * Crypto-typed assets (type = CRYPTO with a crypto_config) owned by a
     * single user. Used by AssetService::getCryptoHoldings() to enrich a
     * user's holdings with live prices.
     */
    public function findCryptoAssetsForUser(User $user): Collection
    {
        return $user->assets()
            ->where('type', 'CRYPTO')
            ->whereNotNull('crypto_config')
            ->get();
    }

    /**
     * Crypto-typed assets (type = CRYPTO with a crypto_config) across all
     * users. Used by the crypto:refresh-prices scheduled command to warm
     * the live-price cache for every coin currently held.
     */
    public function findAllCryptoAssets(): Collection
    {
        return Asset::query()
            ->where('type', 'CRYPTO')
            ->whereNotNull('crypto_config')
            ->get();
    }
}
