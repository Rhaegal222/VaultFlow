<?php

namespace App\Repositories;

use App\Models\User;

class UserRepository
{
    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    /** Caller must retain the transaction across authentication and credential mutation. */
    public function findByEmailForUpdate(string $email): ?User
    {
        if ((new User)->getConnection()->transactionLevel() < 1) {
            throw new \LogicException('Owner lookup requires a transaction.');
        }

        return User::where('email', $email)->lockForUpdate()->first();
    }
}
