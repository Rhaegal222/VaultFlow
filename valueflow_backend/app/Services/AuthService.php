<?php

namespace App\Services;

use App\Data\Auth\LoginData;
use App\Data\Auth\LoginResponseData;
use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\NewAccessToken;

class AuthService
{
    public function __construct(
        protected UserRepository $userRepository
    ) {}

    public function login(LoginData $data): LoginResponseData
    {
        $user = $this->userRepository->findByEmail($data->email);

        if (!$user || !Hash::check($data->password, $user->password)) {
            throw new AuthenticationException(__('auth.failed'));
        }

        $deviceName = $data->device_name ?? 'unknown_device';
        $tokenResult = $user->createToken($deviceName);

        return new LoginResponseData(
            access_token: $tokenResult->plainTextToken,
            token_type: 'Bearer',
            user: $user,
        );
    }

    public function logout(User $user): void
    {
        /** @var \Laravel\Sanctum\PersonalAccessToken|null $token */
        $token = $user->currentAccessToken();

        if ($token) {
            $token->delete();
        }
    }
}
