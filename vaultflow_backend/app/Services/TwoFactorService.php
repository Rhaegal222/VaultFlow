<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Auth\AuthenticationException;

class TwoFactorService
{
    /**
     * OTP code expiration in minutes.
     */
    public const CODE_EXPIRY_MINUTES = 5;

    /**
     * Generate and cache a new OTP code for the user.
     */
    public function generateCode(User $user, ?string $tokenId = null): string
    {
        $code = (string) random_int(100000, 999999);

        $cacheKey = $this->getCacheKey($user, $tokenId);
        Cache::put($cacheKey, $code, now()->addMinutes(self::CODE_EXPIRY_MINUTES));

        return $code;
    }

    /**
     * Verify the OTP code.
     *
     * @throws AuthenticationException
     */
    public function verifyCode(User $user, string $code, ?string $tokenId = null): bool
    {
        $cacheKey = $this->getCacheKey($user, $tokenId);
        $cachedCode = Cache::get($cacheKey);

        if (!$cachedCode || $cachedCode !== $code) {
            throw new AuthenticationException(__('auth.2fa_invalid'));
        }

        // Remove code after successful verification
        Cache::forget($cacheKey);

        return true;
    }

    /**
     * Send the OTP code to the user via email.
     */
    public function sendCode(User $user, string $code): void
    {
        // In production, send via Mail
        // For now, we'll use a simple notification approach
        if (app()->isProduction()) {
            Mail::raw(
                __('auth.2fa_code_sent') . "\n\nCode: {$code}",
                fn($message) => $message
                    ->to($user->email)
                    ->subject('VaultFlow - Verification Code')
            );
        }
    }

    /**
     * Generate cache key for OTP storage.
     */
    protected function getCacheKey(User $user, ?string $tokenId = null): string
    {
        $baseKey = "2fa_code_{$user->id}";

        if ($tokenId) {
            return "{$baseKey}_{$tokenId}";
        }

        return $baseKey;
    }

    /**
     * Check if 2FA is enabled for the user.
     */
    public function isEnabled(User $user): bool
    {
        return $user->two_factor_enabled ?? false;
    }
}
