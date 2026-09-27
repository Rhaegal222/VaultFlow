<?php

declare(strict_types=1);

namespace App\Contracts\Asset;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Contract for the Asset module's repository (STD-008 §4.5). AssetRepository
 * is the only layer allowed to use Eloquent/Query Builder for assets.
 */
interface AssetInterface
{
    public function getAll(User $user): Collection;

    public function create(array $data): Asset;

    public function update(Asset $asset, array $data): Asset;

    public function delete(Asset $asset): void;

    /**
     * Crypto-typed assets (type = CRYPTO with a crypto_config) owned by a
     * single user.
     */
    public function findCryptoAssetsForUser(User $user): Collection;

    /**
     * Crypto-typed assets (type = CRYPTO with a crypto_config) across all
     * users, used to warm the live-price cache.
     */
    public function findAllCryptoAssets(): Collection;
}
