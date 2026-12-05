<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\Transaction;

final class TransactionPolicy
{
    public function view(User $user, Transaction $record): bool
    {
        return (string) $record->user_id === (string) $user->getKey();
    }

    public function update(User $user, Transaction $record): bool
    {
        return $this->view($user, $record);
    }

    public function delete(User $user, Transaction $record): bool
    {
        return $this->view($user, $record);
    }
}
