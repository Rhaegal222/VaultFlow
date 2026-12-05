<?php

namespace App\Services;

use App\Data\Auth\LoginData;
use App\Services\Auth\DeviceSessionService;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Passwords\PasswordBrokerManager;
use Illuminate\Support\Timebox;
use App\Data\Auth\LoginResponseData;
use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class AuthService
{
    /**
     * Token expiration times in minutes.
     */
    public const ACCESS_TOKEN_EXPIRY = 15;
    public const REFRESH_TOKEN_EXPIRY = 20160; // 2 weeks
    public const TWO_FACTOR_TOKEN_EXPIRY = 5;

    public function __construct(
        protected UserRepository $userRepository,
        protected TwoFactorService $twoFactorService,
    ) {}

    /**
     * Authenticate user and return tokens.
     * If 2FA is enabled, returns temporary token and sends OTP.
     */
    public function login(LoginData $data): LoginResponseData
    {
        return DB::transaction(function () use ($data): LoginResponseData {
            $user = $this->userRepository->findByEmailForUpdate($data->email);
            if (! $user || ! Hash::check($data->password, $user->password)) {
                throw new AuthenticationException(__('auth.login_failed'));
            }
            if ($this->twoFactorService->isEnabled($user)) {
                return $this->initiateTwoFactorFlow($user, $data->device_name);
            }

            return $this->createFullTokens($user, $data->device_name);
        });
    }

    /**
     * Initiate 2FA flow: create limited token and send OTP.
     */
    protected function initiateTwoFactorFlow(User $user, ?string $deviceName): LoginResponseData
    {
        $expiration = now()->addMinutes(self::TWO_FACTOR_TOKEN_EXPIRY);
        $deviceName = $deviceName ?? 'unknown_device';

        // Create limited token with 2FA ability only
        $tokenResult = $user->createToken($deviceName, ['issue:2fa'], $expiration);
        $tokenId = $tokenResult->accessToken->id;

        // Generate and send OTP
        $code = $this->twoFactorService->generateCode($user, $tokenId);
        $this->twoFactorService->sendCode($user, $code);

        return LoginResponseData::twoFactorRequired(
            tempToken: $tokenResult->plainTextToken,
            expiresIn: self::TWO_FACTOR_TOKEN_EXPIRY * 60,
        );
    }

    /**
     * Verify 2FA code and issue full tokens.
     */
    public function verifyTwoFactor(User $user, string $code): LoginResponseData
    {
        return DB::transaction(function () use ($user, $code): LoginResponseData {
            $token = $this->lockLegacyCredential($user, ['issue:2fa']);
            $this->twoFactorService->verifyCode($user, $code, (string) $token->id);
            $token->delete();

            return $this->createFullTokens($user);
        });
    }

    /**
     * Create access and refresh tokens for fully authenticated user.
     */
    protected function createFullTokens(User $user, ?string $deviceName = null): LoginResponseData
    {
        $deviceName = $deviceName ?? 'unknown_device';

        // Access token with full permissions
        $accessExpiration = now()->addMinutes(self::ACCESS_TOKEN_EXPIRY);
        $accessToken = $user->createToken("{$deviceName}_access", ['*'], $accessExpiration);

        // Refresh token with limited ability
        $refreshExpiration = now()->addMinutes(self::REFRESH_TOKEN_EXPIRY);
        $refreshToken = $user->createToken("{$deviceName}_refresh", ['issue-access-token'], $refreshExpiration);

        return LoginResponseData::success(
            accessToken: $accessToken->plainTextToken,
            refreshToken: $refreshToken->plainTextToken,
            expiresIn: self::ACCESS_TOKEN_EXPIRY * 60,
            user: $user,
        );
    }

    /**
     * Refresh access token using refresh token.
     *
     * @throws AuthenticationException
     */
    public function refresh(User $user): LoginResponseData
    {
        return DB::transaction(function () use ($user): LoginResponseData {
            $this->lockLegacyCredential($user, ['issue-access-token']);
            $accessExpiration = now()->addMinutes(self::ACCESS_TOKEN_EXPIRY);
            $accessToken = $user->createToken('refreshed_access', ['*'], $accessExpiration);

            return new LoginResponseData(
                access_token: $accessToken->plainTextToken,
                expires_in: self::ACCESS_TOKEN_EXPIRY * 60,
            );
        });
    }

    /**
     * Resend 2FA code.
     */
    public function resendTwoFactorCode(User $user): string
    {
        return DB::transaction(function () use ($user): string {
            $token = $this->lockLegacyCredential($user, ['issue:2fa']);
            $code = $this->twoFactorService->generateCode($user, (string) $token->id);
            $this->twoFactorService->sendCode($user, $code);

            return $code;
        });
    }

    /**
     * Send password reset link.
     */
    public function forgotPassword(array $credentials): string
    {
        // requested_at is trusted queue metadata, never HTTP request data.
        $requestedAt = $credentials['requested_at'] ?? null;
        $db = DB::connection();
        if (!is_int($requestedAt) || $db->getDriverName() !== 'pgsql'
            || $db->transactionLevel() !== 0 || $db->getPdo()->inTransaction()
            || $db->getReadPdo() !== $db->getPdo()
            || (new User())->getConnection() !== $db
            || config('auth.defaults.passwords') !== 'users'
            || config('auth.passwords.users.provider') !== 'users'
            || config('auth.providers.users.model') !== User::class
            || config('auth.providers.users.driver') !== 'eloquent'
            || config('auth.passwords.users.driver', 'database') !== 'database'
            || (config('auth.passwords.users.connection') ?? $db->getName()) !== $db->getName()
            || config('auth.passwords.users.table') !== 'password_reset_tokens') {
            throw new \RuntimeException('Recovery issuance unavailable.');
        }

        return (new Timebox)->call(fn () => $db->transaction(function () use ($credentials, $requestedAt, $db): string {
            $db->statement("SET LOCAL lock_timeout = '15s'");
            $db->statement("SET LOCAL statement_timeout = '20s'");
            // Share the owner lock with reset; a stale queued request must
            // not issue a fresh proof after waiting for this lock.
            $user = $this->userRepository->findByEmailForUpdate($credentials['email']);
            if ($user === null) {
                return Password::INVALID_USER;
            }
            $broker = (new PasswordBrokerManager(app()))->broker('users');
            if (!$broker->getRepository() instanceof \Illuminate\Auth\Passwords\DatabaseTokenRepository) {
                throw new \RuntimeException('Recovery issuance unavailable.');
            }
            $now = (int) $db->selectOne('SELECT floor(extract(epoch from clock_timestamp()))::bigint AS epoch')->epoch;
            if ($requestedAt > $now || $now - $requestedAt >= 60) {
                return Password::RESET_THROTTLED;
            }

            return $broker->sendResetLink(['email' => $user->email]);
        }, 1), 200000);
    }

    /**
     * Reset the user's password.
     */
    public function resetPassword(array $credentials): string
    {
        // Candidate D26-B wiring; publication/activation remains gated by
        // independent review and coordinated integration.
        return app(DeviceSessionService::class)->recoverPassword($credentials);
    }

    /**
     * Logout user by revoking current token.
     */
    public function logout(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $this->lockLegacyCredential($user, ['*'])->delete();
        });
    }

    /**
     * Legacy exchange only. Never detach, rotate or downgrade a family credential.
     * Sanctum authenticates the HTTP bearer; re-read persisted identity under lock.
     *
     * @param list<string> $abilities
     */
    private function lockLegacyCredential(User $user, array $abilities): PersonalAccessToken
    {
        $current = $user->currentAccessToken();
        if (! $current instanceof PersonalAccessToken) {
            throw new AuthenticationException(__('auth.token_invalid'));
        }
        // Common owner -> credential ordering with candidate recovery.
        if (User::query()->whereKey($user->getKey())->lockForUpdate()->first(['id']) === null) {
            throw new AuthenticationException(__('auth.token_invalid'));
        }
        $token = $user->tokens()->whereKey($current->getKey())->lockForUpdate()->first();
        if (! $token instanceof PersonalAccessToken || $token->abilities !== $abilities
            || ! hash_equals($token->token, $current->token)
            || ($token->expires_at !== null && $token->expires_at <= now())
            || DB::table('device_session_credentials')->where('token_id', $token->getKey())->exists()
            || DB::table('device_credential_consumptions')->where('token_id', $token->getKey())->exists()) {
            throw new AuthenticationException(__('auth.token_invalid'));
        }

        return $token;
    }
}
