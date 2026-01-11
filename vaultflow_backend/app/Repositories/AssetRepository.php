<?php

namespace App\Repositories;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class AssetRepository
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
}
