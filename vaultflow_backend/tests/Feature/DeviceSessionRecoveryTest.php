<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Data\Auth\LoginData;
use App\Services\AuthService;
use Illuminate\Auth\AuthenticationException;
use App\Services\Auth\DeviceSessionAuthentication;
use App\Services\Auth\DeviceSessionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

final class DeviceSessionRecoveryTest extends TestCase
{
    // Admission/queue must commit independently at root level. Reuse the
    // existing P6 disposable PostgreSQL lease, not RefreshDatabase savepoints.
    private function isolated(\Closure $scenario): void
    {
        \Tests\Support\SyntheticPostgresDatabase::run(function () use ($scenario): void {
            self::assertSame(\Tests\Support\SyntheticPostgresDatabase::current(),
                \Illuminate\Support\Facades\DB::selectOne('SELECT current_database() AS name')->name);
            self::assertSame(0, \Illuminate\Support\Facades\DB::transactionLevel());
            $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
            $scenario();
            self::assertSame(0, \Illuminate\Support\Facades\DB::transactionLevel());
            self::assertFalse(\Illuminate\Support\Facades\DB::connection()->getPdo()->inTransaction());
        });
    }

    private function fixture(): array
    {
        config(['session.driver' => 'database', 'session.connection' => null, 'session.table' => 'sessions']);
        $owner = User::factory()->create(['password' => 'Synthetic-old-2026!', 'remember_token' => 'synthetic-remember']);
        $other = User::factory()->create();
        $service = app(DeviceSessionService::class);
        $a = $service->issue($owner, 'Synthetic A');
        $b = $service->issue($owner, 'Synthetic B');
        $foreign = $service->issue($other, 'Synthetic foreign');
        $legacy = $owner->createToken('Synthetic legacy', ['*'], now()->addMinutes(10));
        $pending = $owner->createToken('Synthetic pending', [DeviceSessionAuthentication::CHALLENGE_ABILITY], now()->addMinutes(5));
        foreach ([$owner, $other] as $user) {
            DB::table('sessions')->insert(['id' => 'synthetic-browser-'.$user->id, 'user_id' => $user->id,
                'payload' => '', 'last_activity' => 1]);
        }
        $token = Password::broker('users')->createToken($owner);
        $credentials = ['email' => $owner->email, 'token' => $token,
            'password' => 'Synthetic-new-2026!', 'password_confirmation' => 'Synthetic-new-2026!'];
        return [$owner, $other, $service, $a, $b, $foreign, $legacy, $pending, $credentials];
    }

    public function test_verified_recovery_changes_password_and_revokes_owner_only_with_history(): void
    {
        $this->isolated(function (): void {
            [$owner, $other, $service, $a, $b, $foreign, $legacy, $pending, $credentials] = $this->fixture();
            self::assertSame(Password::PASSWORD_RESET, $service->recoverPassword($credentials));
            self::assertTrue(Hash::check($credentials['password'], $owner->fresh()->password));
            self::assertNotSame('synthetic-remember', $owner->fresh()->getRememberToken());
            self::assertSame(0, $owner->tokens()->count());
            foreach ([$a, $b] as $family) {
                self::assertNotNull(DB::table('device_sessions')->where('id', $family['session_id'])->value('revoked_at'));
                self::assertSame(2, DB::table('device_credential_consumptions')->where('session_id', $family['session_id'])
                    ->where('reason', 'revoked')->count());
                self::assertNull(PersonalAccessToken::findToken($family['refresh_token']));
            }
            self::assertNull(PersonalAccessToken::findToken($legacy->plainTextToken));
            self::assertNull(PersonalAccessToken::findToken($pending->plainTextToken));
            self::assertNotNull(PersonalAccessToken::findToken($foreign['access_token']));
            self::assertNotNull(PersonalAccessToken::findToken($foreign['refresh_token']));
            $this->assertDatabaseMissing('sessions', ['user_id' => $owner->id]);
            $this->assertDatabaseHas('sessions', ['user_id' => $other->id]);
            $this->assertDatabaseMissing('password_reset_tokens', ['email' => $owner->email]);
            self::assertSame(Password::INVALID_TOKEN, $service->recoverPassword($credentials));
            $this->assertDatabaseCount('device_credential_consumptions', 4);
        });
    }

    public function test_invalid_proof_and_rollback_preserve_credentials_and_password(): void
    {
        $this->isolated(function (): void {
            [$owner, $other, $service, $a, $b, $foreign, $legacy, $pending, $credentials] = $this->fixture();
            self::assertSame(Password::INVALID_TOKEN, $service->recoverPassword(array_replace($credentials, ['token' => 'synthetic-invalid'])));
            try {
                DB::transaction(function () use ($service, $credentials): void {
                    self::assertSame(Password::PASSWORD_RESET, $service->recoverPassword($credentials));
                    throw new \RuntimeException('Synthetic rollback.');
                });
                self::fail('Expected rollback.');
            } catch (\RuntimeException $error) {
                self::assertSame('Synthetic rollback.', $error->getMessage());
            }
            self::assertTrue(Hash::check('Synthetic-old-2026!', $owner->fresh()->password));
            self::assertSame('synthetic-remember', $owner->fresh()->getRememberToken());
            self::assertSame(6, $owner->tokens()->count());
            $this->assertDatabaseCount('device_credential_consumptions', 0);
            $this->assertDatabaseHas('sessions', ['user_id' => $owner->id]);
            $this->assertDatabaseHas('password_reset_tokens', ['email' => $owner->email]);
            self::assertNotNull(PersonalAccessToken::findToken($a['refresh_token']));
            self::assertSame(Password::PASSWORD_RESET, $service->recoverPassword($credentials));
        });
    }

    public function test_logout_revokes_only_the_current_family(): void
    {
        $this->isolated(function (): void {
            [$owner, $other, $service, $a, $b, $foreign, $legacy, $pending, $credentials] = $this->fixture();
            app(DeviceSessionAuthentication::class)->revoke(
                $owner->withAccessToken(PersonalAccessToken::findToken($a['access_token'])), $a['access_token']);
            self::assertNull(PersonalAccessToken::findToken($a['access_token']));
            self::assertNull(PersonalAccessToken::findToken($a['refresh_token']));
            self::assertNotNull(PersonalAccessToken::findToken($b['access_token']));
            self::assertNotNull(PersonalAccessToken::findToken($b['refresh_token']));
            self::assertNotNull(PersonalAccessToken::findToken($foreign['access_token']));
            self::assertNotNull(PersonalAccessToken::findToken($legacy->plainTextToken));
            self::assertNotNull(PersonalAccessToken::findToken($pending->plainTextToken));
            $this->assertDatabaseCount('device_credential_consumptions', 2);
        });
    }

    public function test_reset_http_contract_and_stale_authenticated_legacy_credentials(): void
    {
        $this->isolated(function (): void {
            [$owner, $other, $service, $a, $b, $foreign, $legacy, $pending, $credentials] = $this->fixture();
            $old = $owner->fresh();
            $refresh = $owner->createToken('Synthetic legacy refresh', ['issue-access-token'], now()->addMinutes(10));
            $challenge = $owner->createToken('Synthetic legacy challenge', ['issue:2fa'], now()->addMinutes(5));
            $refreshModel = $refresh->accessToken;
            $challengeModel = $challenge->accessToken;
            $this->postJson('/api/v1/auth/reset-password', $credentials)->assertOk()
                ->assertHeader('Pragma', 'no-cache');
            $this->postJson('/api/v1/auth/reset-password', $credentials)->assertStatus(400)
                ->assertJsonPath('errors.code', 'AUTH_RECOVERY_INVALID');
            $auth = app(AuthService::class);
            foreach ([
                fn () => $auth->refresh($old->withAccessToken($refreshModel)),
                fn () => $auth->verifyTwoFactor($old->withAccessToken($challengeModel), 'synthetic-invalid'),
                fn () => $auth->resendTwoFactorCode($old->withAccessToken($challengeModel)),
                fn () => $service->issue($old, 'Synthetic stale caller'),
                fn () => $auth->login(new LoginData($owner->email, 'Synthetic-old-2026!', 'Synthetic old login')),
            ] as $attempt) {
                try {
                    $attempt();
                    self::fail('Stale authorization admitted after reset.');
                } catch (AuthenticationException) {
                    self::assertSame(0, $owner->tokens()->count());
                }
            }
            $auth->login(new LoginData($owner->email, $credentials['password'], 'Synthetic fresh login'));
            self::assertSame(2, $owner->tokens()->count());
            self::assertNotNull(PersonalAccessToken::findToken($foreign['access_token']));
        });
    }

    public function test_expired_proof_does_not_mutate_owner(): void
    {
        $this->isolated(function (): void {
            [$owner, $other, $service, $a, $b, $foreign, $legacy, $pending, $credentials] = $this->fixture();
            DB::table('password_reset_tokens')->where('email', $owner->email)
                ->update(['created_at' => now()->subMinutes((int) config('auth.passwords.users.expire') + 1)]);
            self::assertSame(Password::INVALID_TOKEN, $service->recoverPassword($credentials));
            self::assertTrue(Hash::check('Synthetic-old-2026!', $owner->fresh()->password));
            self::assertSame(6, $owner->tokens()->count());
            $this->assertDatabaseCount('device_credential_consumptions', 0);
        });
    }

    public function test_unsupported_session_store_fails_before_mutation(): void
    {
        $this->isolated(function (): void {
            [$owner, $other, $service, $a, $b, $foreign, $legacy, $pending, $credentials] = $this->fixture();
            config(['session.driver' => 'array']);
            try {
                $service->recoverPassword($credentials);
                self::fail('Unsupported storage admitted.');
            } catch (\RuntimeException $error) {
                self::assertSame('Unsupported atomic recovery storage.', $error->getMessage());
            }
            self::assertSame(6, $owner->tokens()->count());
            self::assertTrue(Hash::check('Synthetic-old-2026!', $owner->fresh()->password));
            $this->assertDatabaseCount('device_credential_consumptions', 0);
            $this->assertDatabaseHas('password_reset_tokens', ['email' => $owner->email]);
        });
    }

    public function test_real_http_invalid_recovery_responses_are_uniform_and_do_not_mutate(): void
    {
        $this->isolated(function (): void {
            [$owner, $other, $service, $a, $b, $foreign, $legacy, $pending, $credentials] = $this->fixture();
            $withoutProof = User::factory()->create();
            $unknown = 'absent-'.\Illuminate\Support\Str::uuid().'@example.test';
            $originalHash = $owner->fresh()->password;
            $first = null;
            foreach ([
                array_replace($credentials, ['email' => $unknown]),
                array_replace($credentials, ['email' => $withoutProof->email]),
                array_replace($credentials, ['token' => 'synthetic-invalid-proof']),
                array_replace($credentials, ['email' => $other->email]),
            ] as $input) {
                $response = $this->postJson('/api/v1/auth/reset-password', $input)->assertStatus(400)
                    ->assertJsonPath('errors.code', 'AUTH_RECOVERY_INVALID')
                    ->assertHeader('Pragma', 'no-cache');
                self::assertTrue($response->headers->hasCacheControlDirective('private'));
                self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
                $first ??= $response->json();
                self::assertSame($first, $response->json());
            }
            DB::table('password_reset_tokens')->where('email', $owner->email)
                ->update(['created_at' => now()->subMinutes((int) config('auth.passwords.users.expire') + 1)]);
            $expired = $this->postJson('/api/v1/auth/reset-password', $credentials)->assertStatus(400);
            self::assertSame($first, $expired->json());
            self::assertTrue($expired->headers->hasCacheControlDirective('no-store'));
            config(['session.driver' => 'array']);
            $unavailable = $this->postJson('/api/v1/auth/reset-password', $credentials)->assertStatus(500)
                ->assertJsonPath('errors.code', 'AUTH_UNAVAILABLE')
                ->assertJsonPath('message', __('auth.service_unavailable'))
                ->assertDontSee('Unsupported atomic recovery storage.');
            self::assertTrue($unavailable->headers->hasCacheControlDirective('no-store'));
            self::assertSame($originalHash, $owner->fresh()->password);
            self::assertSame('synthetic-remember', $owner->fresh()->getRememberToken());
            self::assertSame(6, $owner->tokens()->count());
            self::assertNotNull(PersonalAccessToken::findToken($foreign['access_token']));
            $this->assertDatabaseCount('device_credential_consumptions', 0);
            $this->assertDatabaseHas('password_reset_tokens', ['email' => $owner->email]);
            $this->assertDatabaseHas('sessions', ['user_id' => $owner->id]);
        });
    }

    public function test_old_remember_proof_is_rejected_by_fresh_framework_provider(): void
    {
        $this->isolated(function (): void {
            [$owner, $other, $service, $a, $b, $foreign, $legacy, $pending, $credentials] = $this->fixture();
            $provider = app('auth')->createUserProvider('users');
            $old = $owner->fresh()->getRememberToken();
            $foreignRemember = $other->fresh()->getRememberToken();
            self::assertSame($owner->id, $provider->retrieveByToken($owner->id, $old)->id);
            $store = new \Illuminate\Session\Store('synthetic-recaller', new \Illuminate\Session\ArraySessionHandler(120));
            $guard = new \App\Services\Auth\RecoveryBoundSessionGuard('web', $provider, $store,
                hashKey: config('app.key'));
            $recaller = $owner->id.'|'.$old.'|'.$guard->hashPasswordForCookie($owner->password);
            self::assertSame(Password::PASSWORD_RESET, $service->recoverPassword($credentials));
            self::assertNull($provider->retrieveByToken($owner->id, $old));
            $guard->setRequest(\Illuminate\Http\Request::create('/', 'GET', [], [$guard->getRecallerName() => $recaller]));
            self::assertNull($guard->user());
            self::assertNotSame($old, $owner->fresh()->getRememberToken());
            self::assertSame($foreignRemember, $other->fresh()->getRememberToken());
        });
    }

    public function test_preloaded_browser_session_cannot_regain_identity_via_regenerated_id_after_recovery(): void
    {
        $this->isolated(function (): void {
            [$owner, $other, $service, $a, $b, $foreign, $legacy, $pending, $credentials] = $this->fixture();
            $provider = app('auth')->createUserProvider('users');
            $id = \Illuminate\Support\Str::random(40);
            $handler = new \Illuminate\Session\DatabaseSessionHandler(DB::connection(), 'sessions', 120, app());
            $store = new \Illuminate\Session\Store('synthetic-browser', $handler, $id);
            $guard = new \App\Services\Auth\RecoveryBoundSessionGuard('web', $provider, $store,
                hashKey: config('app.key'));
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $owner->id,
                'payload' => base64_encode(serialize([$guard->getName() => $owner->id,
                    'password_hash_web' => $guard->hashPasswordForCookie($owner->password)])),
                'last_activity' => now()->timestamp]);
            $store->start();
            self::assertSame($owner->id, $guard->user()->id);

            self::assertSame(Password::PASSWORD_RESET, $service->recoverPassword($credentials));
            $this->assertDatabaseMissing('sessions', ['id' => $id]);
            $store->save();
            $this->assertDatabaseMissing('sessions', ['id' => $id]);

            // Preserve the stale request's loaded payload; a new ID alone is not
            // proof of authentication. Denial must work even without the old row.
            $store->migrate(true);
            $regenerated = $store->getId();
            self::assertNotSame($id, $regenerated);
            $store->save();
            $fresh = new \Illuminate\Session\Store('synthetic-browser',
                new \Illuminate\Session\DatabaseSessionHandler(DB::connection(), 'sessions', 120, app()), $regenerated);
            $fresh->start();
            $freshGuard = new \App\Services\Auth\RecoveryBoundSessionGuard('web', $provider, $fresh,
                hashKey: config('app.key'));
            self::assertNull($freshGuard->user(), 'A previously loaded identity must not regain authorization.');
            self::assertNull($guard->user(), 'A cached identity must also be rejected after reset.');
            self::assertNull($fresh->get($freshGuard->getName()));
            self::assertNull($fresh->get('password_hash_web'));

            // New password-bound browser authentication remains possible.
            $freshGuard->login($owner->fresh());
            self::assertSame($owner->id, $freshGuard->user()->id);
        });
    }

    public function test_unbound_browser_identity_is_not_upgraded_and_api_requires_bearer(): void
    {
        $this->isolated(function (): void {
            [$owner] = $this->fixture();
            $guard = app('auth')->guard('web');
            self::assertInstanceOf(\App\Services\Auth\RecoveryBoundSessionGuard::class, $guard);
            $guard->getSession()->put($guard->getName(), $owner->id);
            self::assertNull($guard->user());
            $guard->login($owner);
            self::assertSame($owner->id, $guard->user()->id);
            self::assertSame([], config('sanctum.guard'));
            $this->getJson('/api/v1/auth/me')->assertUnauthorized();
        });
    }
}
