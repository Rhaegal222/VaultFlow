<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Data\Auth\LoginData;
use App\Models\User;
use App\Services\AuthService;
use App\Services\TwoFactorService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Internal candidate, deliberately not exposed by a production route.
 * The pending ability cannot be exchanged by legacy AuthService.
 */
final class DeviceSessionAuthentication
{
    public const CHALLENGE_ABILITY = 'device-session:challenge';

    public function __construct(
        private DeviceSessionService $sessions,
        private TwoFactorService $twoFactor,
        private CurrentDeviceSessionVerifier $verifier,
    ) {}

    public function login(#[\SensitiveParameter] LoginData $data): array
    {
        $label = $data->device_name ?? 'unknown_device';
        if (trim($label) === '' || mb_strlen($label) > 255) {
            $this->deny();
        }

        return DB::transaction(function () use ($data, $label): array {
            $user = User::query()->where('email', $data->email)->lockForUpdate()->first();
            if ($user === null || ! Hash::check($data->password, $user->password)) {
                $this->deny();
            }
            if (! $this->twoFactor->isEnabled($user)) {
                return ['two_factor_required' => false] + $this->sessions->issue($user, $label);
            }

            $token = $user->createToken($label, [self::CHALLENGE_ABILITY], now()->addMinutes(AuthService::TWO_FACTOR_TOKEN_EXPIRY));
            $code = $this->twoFactor->generateCode($user, (string) $token->accessToken->id);
            $this->twoFactor->sendCode($user, $code);

            return [
                'two_factor_required' => true,
                'challenge_token' => $token->plainTextToken,
                'expires_in' => AuthService::TWO_FACTOR_TOKEN_EXPIRY * 60,
            ];
        });
    }

    /** Caller identity is derived by Sanctum, not supplied by the request body. */
    public function complete(User $authenticated, #[\SensitiveParameter] string $bearer, #[\SensitiveParameter] string $code): array
    {
        return DB::transaction(function () use ($authenticated, $bearer, $code): array {
            $current = $authenticated->currentAccessToken();
            if (! $current instanceof PersonalAccessToken) {
                $this->deny();
            }
            $user = User::query()->whereKey($authenticated->getKey())->lockForUpdate()->first();
            if ($user === null || ! $this->twoFactor->isEnabled($user)) {
                $this->deny();
            }
            $token = $user->tokens()->whereKey($current->getKey())->lockForUpdate()->first();
            if (! $token instanceof PersonalAccessToken || $token->abilities !== [self::CHALLENGE_ABILITY]
                || $token->expires_at === null || $token->expires_at <= now()
                || strlen($bearer) > 512 || ! preg_match('/^([1-9][0-9]{0,18})\|([^|\s]+)$/D', $bearer, $parts)
                || $parts[1] !== (string) $token->id
                || ! hash_equals($token->token, hash('sha256', $parts[2]))
                || ! hash_equals($token->token, $current->token)) {
                $this->deny();
            }

            // Serialize verification of this challenge, including concurrent stale guards.
            $this->twoFactor->verifyCode($user, $code, (string) $token->id);
            $label = $token->name;
            $token->delete();

            return ['two_factor_required' => false] + $this->sessions->issue($user, $label);
        });
    }

    public function refresh(User $user, #[\SensitiveParameter] string $bearer): array
    {
        $this->verifier->verify($user, $bearer, 'refresh');

        return $this->sessions->rotate($user);
    }

    public function revoke(User $user, #[\SensitiveParameter] string $bearer): void
    {
        $this->verifier->verify($user, $bearer, 'access');
        $this->sessions->revokeCurrentFamily($user);
    }

    private function deny(): never
    {
        throw new AuthenticationException(__('auth.token_invalid'));
    }
}
