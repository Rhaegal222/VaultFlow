<?php

namespace App\Data\Auth;

use App\Models\User;
use Spatie\LaravelData\Data;

class LoginResponseData extends Data
{
    public function __construct(
        public string $access_token,
        public string $token_type = 'Bearer',
        public ?string $refresh_token = null,
        public ?int $expires_in = null,
        public bool $two_factor_required = false,
        public ?User $user = null,
    ) {}

    /**
     * Create response for 2FA required flow.
     */
    public static function twoFactorRequired(string $tempToken, int $expiresIn): self
    {
        return new self(
            access_token: $tempToken,
            expires_in: $expiresIn,
            two_factor_required: true,
        );
    }

    /**
     * Create response for successful login (with or without 2FA).
     */
    public static function success(
        string $accessToken,
        string $refreshToken,
        int $expiresIn,
        User $user
    ): self {
        return new self(
            access_token: $accessToken,
            refresh_token: $refreshToken,
            expires_in: $expiresIn,
            user: $user,
        );
    }
}
