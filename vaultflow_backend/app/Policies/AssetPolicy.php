<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\Asset;

final class AssetPolicy
{
    public function view(User $user, Asset $record): bool
    {
        return (string) $record->user_id === (string) $user->getKey();
    }

    public function update(User $user, Asset $record): bool
    {
        return $this->view($user, $record);
    }

    public function delete(User $user, Asset $record): bool
    {
        return $this->view($user, $record);
    }
}
