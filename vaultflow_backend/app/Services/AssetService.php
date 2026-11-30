<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\Assets\AssetData;
use App\Models\Asset;
use App\Models\User;
use App\Repositories\AssetRepository;
use App\Services\Asset\AssetCryptoPriceService;
use Illuminate\Database\Eloquent\Collection;

class AssetService
{
    public function __construct(
        protected AssetRepository $repository,
        protected AssetCryptoPriceService $cryptoPriceService
    ) {}

    /**
     * Get all assets for a user.
     */
    public function getAll(User $user): Collection
    {
        return $this->repository->getAll($user);
    }

    /**
     * Create a new asset.
     */
    public function create(User $user, AssetData $data): Asset
    {
        // Ensure user_id is injected
        $attributes = array_merge($data->toArray(), ['user_id' => $user->id]);
        return $this->repository->create($attributes);
    }

    /**
     * Update an existing asset.
     */
    public function update(Asset $asset, AssetData $data): Asset
    {
        return $this->repository->update($asset, $data->toArray());
    }

    /** Validated partial legacy update; omitted fields must remain untouched. */
    public function updatePartial(Asset $asset, array $attributes): Asset
    {
        $allowed = ['name', 'type', 'tracking_enabled', 'balance', 'interest_config', 'crypto_config'];
        if (array_diff(array_keys($attributes), $allowed) !== []) {
            throw \Illuminate\Validation\ValidationException::withMessages(['asset' => 'Unsupported asset update field.']);
        }

        return $this->repository->update($asset, $attributes);
    }

    /**
     * Delete an asset.
     */
    public function delete(Asset $asset): void
    {
        $this->repository->delete($asset);
    }

    /**
     * Get the user's crypto holdings enriched with live EUR prices,
     * current value and unrealized gain/loss.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCryptoHoldings(User $user): array
    {
        $cryptoAssets = $this->repository->findCryptoAssetsForUser($user);

        $coinIds = $cryptoAssets
            ->map(fn (Asset $asset) => $asset->crypto_config['coin_id'] ?? null)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $prices = $this->cryptoPriceService->getPrices($coinIds);

        return $cryptoAssets->map(function (Asset $asset) use ($prices) {
            $config = $asset->crypto_config ?? [];
            $coinId = $config['coin_id'] ?? null;
            $quantity = (float) ($config['quantity'] ?? 0);
            $costBasis = (float) ($config['cost_basis'] ?? 0);

            $priceInfo = $prices[$coinId] ?? ['price' => null, 'updated_at' => null, 'stale' => true];
            $currentPrice = $priceInfo['price'];
            $currentValue = $currentPrice !== null ? round($currentPrice * $quantity, 2) : null;

            $gainLoss = $currentValue !== null ? round($currentValue - $costBasis, 2) : null;
            $gainLossPct = $currentValue !== null && $costBasis > 0
                ? round(($gainLoss / $costBasis) * 100, 2)
                : null;

            return [
                'asset_id' => $asset->id,
                'name' => $asset->name,
                'coin_id' => $coinId,
                'symbol' => $config['symbol'] ?? null,
                'quantity' => $quantity,
                'cost_basis' => $costBasis,
                'current_unit_price' => $currentPrice,
                'current_value' => $currentValue,
                'unrealized_gain_loss' => $gainLoss,
                'unrealized_gain_loss_pct' => $gainLossPct,
                'currency' => 'EUR',
                'price_updated_at' => $priceInfo['updated_at'],
                'price_stale' => $priceInfo['stale'],
            ];
        })->all();
    }

    /**
     * Search CoinGecko for coin ids/symbols/names matching a free-text
     * query, for the asset form's coin-id autocomplete.
     *
     * @return array<int, array{id: string, symbol: string, name: string}>
     */
    public function searchCryptoCoins(string $query): array
    {
        return $this->cryptoPriceService->searchCoins($query);
    }
}
