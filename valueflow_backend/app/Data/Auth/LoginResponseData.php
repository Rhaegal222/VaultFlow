<?php

namespace App\Data\Auth;

use App\Models\User;
use Spatie\LaravelData\Data;

class LoginResponseData extends Data
{
    public function __construct(
        public string $access_token,
        public string $token_type,
        public User $user,
    ) {}
}
