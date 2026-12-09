<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\User;
use App\Services\AuthService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Passwords\PasswordBrokerManager;
use Illuminate\Auth\Passwords\DatabaseTokenRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use InvalidArgumentException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Internal candidate only. Issue requires a trusted completed login; never call
 * from a client-supplied user id or a pending challenge. No HTTP binding yet.
 */
final class DeviceSessionService
{
    /** @return array{session_id:string,access_token:string,refresh_token:string,generation:int,access_expires_at:string,refresh_expires_at:string} */
    public function issue(User $user, string $deviceLabel): array
    {
        if (trim($deviceLabel) === '' || mb_strlen($deviceLabel) > 255) {
            throw new InvalidArgumentException('Invalid device label.');
        }

        return DB::transaction(function () use ($user, $deviceLabel): array {
            $locked = $this->lockOwner($user);
            // Reject a previously authenticated model crossing a password reset.
            // Callers must still prove a completed login under this lock.
            if (! hash_equals($locked->getAuthPassword(), $user->getAuthPassword())
                || (bool) $locked->two_factor_enabled !== (bool) $user->two_factor_enabled) {
                $this->deny();
            }
            $id = (string) Str::uuid();
            $now = CarbonImmutable::now();
            $until = $now->addMinutes(AuthService::REFRESH_TOKEN_EXPIRY);
            DB::table('device_sessions')->insert([
                'id' => $id, 'user_id' => $user->getKey(), 'device_label' => $deviceLabel,
                'issued_at' => $now, 'expires_at' => $until, 'generation' => 1,
            ]);

            return $this->mint($user, $id, $now, $until, 1);
        });
    }

    /** Rotate both credentials, preserving the original family deadline. */
    public function rotate(User $user): array
    {
        try {
            return DB::transaction(function () use ($user): array {
                [$session, $now] = $this->lockCurrent($user, 'refresh');
                $this->removeCredentials($session->id, $now, 'rotated');
                DB::table('device_sessions')->where('id', $session->id)->increment('generation');

                return $this->mint($user, $session->id, $now, CarbonImmutable::parse($session->expires_at), (int) $session->generation + 1);
            });
        } catch (ConsumedCredentialReuseException $reuse) {
            // The failed rotation rolled back; revoke the family in its own
            // transaction so the revocation survives, then deny fail-closed.
            $this->revokeFamily($reuse->sessionId);
            $this->deny();
        }
    }

    /** Explicit single-family command, not a choice of public logout/reset policy. */
    public function revokeCurrentFamily(User $user): void
    {
        try {
            DB::transaction(function () use ($user): void {
                [$session, $now] = $this->lockCurrent($user, 'access');
                $this->removeCredentials($session->id, $now, 'revoked');
                DB::table('device_sessions')->where('id', $session->id)->update(['revoked_at' => $now]);
            });
        } catch (ConsumedCredentialReuseException $reuse) {
            $this->revokeFamily($reuse->sessionId);
            $this->deny();
        }
    }

    /** Revoke one family in its own transaction; idempotent if already revoked. */
    private function revokeFamily(string $sessionId): void
    {
        DB::transaction(function () use ($sessionId): void {
            $session = DB::table('device_sessions')->where('id', $sessionId)->lockForUpdate()->first();
            if ($session === null || $session->revoked_at !== null) {
                return;
            }
            $now = CarbonImmutable::now();
            $this->removeCredentials($sessionId, $now, 'revoked');
            DB::table('device_sessions')->where('id', $sessionId)->update(['revoked_at' => $now]);
        });
    }

    /**
     * D26-B internal recovery candidate. The database password broker verifies
     * and consumes the proof inside the owner-locked transaction.
     * Not wired to HTTP: legacy issuance, browser in-flight writes and all
     * mutation guards still require coordinated transition review.
     */
    public function recoverPassword(#[\SensitiveParameter] array $credentials): string
    {
        $validated = Validator::make($credentials, [
            'email' => ['required', 'string', 'email', 'max:255'],
            'token' => ['required', 'string', 'max:512'],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
            'password_confirmation' => ['required', 'string'],
        ])->validate();

        $connection = DB::connection();
        $name = $connection->getName();
        if ($connection->getDriverName() !== 'pgsql'
            || config('auth.defaults.passwords') !== 'users'
            || config('auth.passwords.users.provider') !== 'users'
            || config('auth.providers.users.model') !== User::class
            || config('auth.providers.users.driver') !== 'eloquent'
            || config('auth.passwords.users.driver', 'database') !== 'database'
            || (config('auth.passwords.users.connection') ?? $name) !== $name
            || config('auth.passwords.users.table') !== 'password_reset_tokens'
            || config('session.driver') !== 'database'
            || (config('session.connection') ?? $name) !== $name
            || config('session.table') !== 'sessions'
            || (new User)->getConnection() !== $connection
            || (new User)->tokens()->getRelated()->getConnection() !== $connection) {
            throw new \RuntimeException('Unsupported atomic recovery storage.');
        }

        // Every admitted recovery performs the same dummy hash preparation.
        // Early negative paths perform one comparable check in the broker's
        // normal timebox; the broker is still the sole positive proof authority.
        $dummyHash = Hash::make('vaultflow-recovery-dummy');
        $denyProof = static function (string $status) use ($dummyHash): string {
            return (new Timebox)->call(static function () use ($dummyHash, $status): string {
                Hash::check('vaultflow-recovery-dummy-mismatch', $dummyHash);
                return $status;
            }, 200000);
        };
        return (new Timebox)->call(fn () => $connection->transaction(function () use ($validated, $connection, $denyProof): string {
            // Lock before broker verification, not only inside its callback:
            // a competing recovery must recheck the already consumed proof.
            $owner = User::query()->where('email', $validated['email'])->lockForUpdate()->first();
            if ($owner === null) {
                return $denyProof(Password::INVALID_USER);
            }
            // The token row is locked before checking its proof. A fresh framework
            // broker resolves its database repository on the current connection,
            // not a cached instance created under another connection/configuration.
            $proof = $connection->table('password_reset_tokens')->where('email', $owner->getEmailForPasswordReset())
                ->lockForUpdate()->first(['email', 'created_at']);
            if ($proof === null || $proof->created_at === null
                || \Illuminate\Support\Carbon::parse($proof->created_at)
                    ->addSeconds((int) config('auth.passwords.users.expire') * 60)->isPast()) {
                return $denyProof(Password::INVALID_TOKEN);
            }
            $broker = (new PasswordBrokerManager(app()))->broker('users');
            if (! $broker->getRepository() instanceof DatabaseTokenRepository) {
                throw new \RuntimeException('Unsupported atomic recovery storage.');
            }

            return $broker->reset($validated, function (User $verified, string $password) use ($owner, $connection): void {
                if ($verified->getKey() !== $owner->getKey() || $verified->getConnection() !== $connection) {
                    $this->deny();
                }
                $now = CarbonImmutable::now();
                $families = DB::table('device_sessions')->where('user_id', $owner->getKey())
                    ->whereNull('revoked_at')->orderBy('id')->lockForUpdate()->get(['id']);
                foreach ($families as $family) {
                    // Preserve history, including for expired but not yet revoked families.
                    $this->removeCredentials($family->id, $now, 'revoked');
                    DB::table('device_sessions')->where('id', $family->id)->update(['revoked_at' => $now]);
                }
                // Remaining owner tokens are legacy or pending challenges.
                // A cached OTP without its deleted token cannot complete the candidate exchange.
                $owner->tokens()->delete();
                DB::table('sessions')->where('user_id', $owner->getKey())->delete();
                $owner->forceFill(['password' => Hash::make($password)])
                    ->setRememberToken(Str::random(60));
                if (! $owner->saveOrFail()) {
                    throw new \RuntimeException('Password recovery persistence rejected.');
                }
                $connection->afterCommit(static function () use ($owner): void {
                    // A post-commit listener failure cannot undo the recovery or
                    // misrepresent a committed password reset as a retryable failure.
                    try {
                        event(new \Illuminate\Auth\Events\PasswordReset($owner));
                    } catch (\Throwable) {
                        try {
                            \Illuminate\Support\Facades\Log::warning('Post-commit password reset notification failed.');
                        } catch (\Throwable) {
                            // No secrets or user identifiers in this diagnostic.
                        }
                    }
                });
            });
        }), 200000);
    }

    /**
     * The caller must be authenticated; re-read the credential under the family lock.
     * Reuse of an already-consumed credential (GAP-26-01, issue #26) throws
     * ConsumedCredentialReuseException: the consumption ledger records every
     * consumed credential with its proof digest, so a replayed bearer stays
     * recognizable even though its token row is gone. Callers revoke the
     * family in a separate transaction and then deny.
     */
    private function lockCurrent(User $user, string $role): array
    {
        $current = $user->currentAccessToken();
        if (! $current instanceof PersonalAccessToken) {
            $this->deny();
        }
        $this->lockOwner($user);
        // Reuse check FIRST: consuming a credential deletes its token row,
        // and the link row follows via the token foreign key's ON DELETE
        // CASCADE, so a replayed bearer has no link row left. The consumption
        // ledger is the only remaining record, keyed by the same token id.
        $consumed = DB::table('device_credential_consumptions')
            ->where('token_id', $current->getKey())
            ->first(['session_id', 'proof_digest', 'original_expires_at']);
        if ($consumed !== null
            && CarbonImmutable::parse($consumed->original_expires_at) > CarbonImmutable::now()
            && hash_equals($consumed->proof_digest, ConsumedDeviceCredential::digest($current->token))) {
            $session = DB::table('device_sessions')->where('id', $consumed->session_id)
                ->where('user_id', $user->getKey())->lockForUpdate()->first();
            if ($session !== null && $session->revoked_at === null) {
                // Do not revoke here: the caller's transaction rolls back on
                // the denial, which would undo the revocation. Signal the
                // reuse so the caller revokes the family in its own
                // transaction.
                throw new ConsumedCredentialReuseException($session->id);
            }
            $this->deny();
        }
        $link = DB::table('device_session_credentials')->where('token_id', $current->getKey())->first();
        if ($link === null) {
            $this->deny();
        }
        $session = DB::table('device_sessions')->where('id', $link->session_id)
            ->where('user_id', $user->getKey())->lockForUpdate()->first();
        $now = CarbonImmutable::now();
        if ($session === null || $session->revoked_at !== null || CarbonImmutable::parse($session->expires_at) <= $now) {
            $this->deny();
        }
        $link = DB::table('device_session_credentials')->where('session_id', $session->id)
            ->where('token_id', $current->getKey())->where('role', $role)->first();
        $token = $user->tokens()->whereKey($current->getKey())->lockForUpdate()->first();
        $ability = $role === 'refresh' ? 'issue-access-token' : '*';
        if ($link === null || $token === null || $token->abilities !== [$ability]
            || ! hash_equals($token->token, $current->token)
            || $token->expires_at === null || $token->expires_at <= $now
            || $token->expires_at > CarbonImmutable::parse($session->expires_at)) {
            $this->deny();
        }

        return [$session, $now];
    }

    /**
     * Owner -> family -> credential is the common mutation order. Retain the
     * owner row lock until the outer transaction commits, so a future verified
     * recovery command can serialize against issuance and rotation.
     * This is not a recovery authorization or revocation policy.
     */
    private function lockOwner(User $user): User
    {
        $locked = User::query()->whereKey($user->getKey())->lockForUpdate()->first();
        if ($locked === null) {
            $this->deny();
        }

        return $locked;
    }

    private function mint(User $user, string $id, CarbonImmutable $now, CarbonImmutable $until, int $generation): array
    {
        $accessUntil = $now->addMinutes(AuthService::ACCESS_TOKEN_EXPIRY);
        if ($accessUntil > $until) {
            $accessUntil = $until;
        }
        $access = $user->createToken('device_access', ['*'], $accessUntil);
        $refresh = $user->createToken('device_refresh', ['issue-access-token'], $until);
        DB::table('device_session_credentials')->insert([
            ['session_id' => $id, 'token_id' => $access->accessToken->getKey(), 'role' => 'access',
                'user_id' => $user->getKey(), 'generation' => $generation, 'tokenable_type' => $user->getMorphClass(),
                'token_abilities' => $access->accessToken->getRawOriginal('abilities')],
            ['session_id' => $id, 'token_id' => $refresh->accessToken->getKey(), 'role' => 'refresh',
                'user_id' => $user->getKey(), 'generation' => $generation, 'tokenable_type' => $user->getMorphClass(),
                'token_abilities' => $refresh->accessToken->getRawOriginal('abilities')],
        ]);

        // Derive deadlines from the token models' stored precision, not a nominal TTL.
        return [
            'session_id' => $id,
            'access_token' => $access->plainTextToken,
            'refresh_token' => $refresh->plainTextToken,
            'generation' => $generation,
            'access_expires_at' => CarbonImmutable::instance($access->accessToken->expires_at)->utc()->toIso8601String(),
            'refresh_expires_at' => CarbonImmutable::instance($refresh->accessToken->expires_at)->utc()->toIso8601String(),
        ];
    }

    private function removeCredentials(string $id, CarbonImmutable $now, string $reason): void
    {
        $rows = DB::table('device_session_credentials as c')
            ->join('personal_access_tokens as t', 't.id', '=', 'c.token_id')
            ->where('c.session_id', $id)->orderBy('c.token_id')
            ->select('c.token_id', 'c.generation', 'c.role', 't.token', 't.expires_at')
            ->lockForUpdate()->get();
        foreach ($rows as $row) {
            DB::table('device_credential_consumptions')->insert([
                'token_id' => $row->token_id, 'session_id' => $id,
                'generation' => $row->generation, 'role' => $row->role,
                'proof_digest' => ConsumedDeviceCredential::digest($row->token),
                'consumed_at' => $now, 'original_expires_at' => $row->expires_at,
                'reason' => $reason,
            ]);
        }
        DB::table('personal_access_tokens')->whereIn('id', $rows->pluck('token_id'))->delete();
    }

    private function deny(): never
    {
        throw new AuthenticationException(__('auth.token_invalid'));
    }
}
