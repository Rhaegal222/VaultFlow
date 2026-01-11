<?php

namespace App\Services;

use App\Data\Assets\AssetData;
use App\Models\Asset;
use App\Models\User;
use App\Repositories\AssetRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Collection;

class AssetService
{
    public function __construct(
        protected AssetRepository $repository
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

    /**
     * Delete an asset.
     */
    public function delete(Asset $asset): void
    {
        $this->repository->delete($asset);
    }
}
