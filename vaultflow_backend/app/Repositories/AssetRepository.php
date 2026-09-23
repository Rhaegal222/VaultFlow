<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Asset\AssetInterface;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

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
        $asset->update($data);
        return $asset->refresh();
    }

    public function delete(Asset $asset): void
    {
        $asset->delete();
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
