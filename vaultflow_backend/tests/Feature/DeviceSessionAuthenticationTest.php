<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Auth\LoginData;
use App\Models\User;
use App\Services\Auth\DeviceSessionAuthentication;
use App\Services\AuthService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

final class DeviceSessionAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function owner(bool $twoFactor): User
    {
        return User::factory()->create(['password' => 'synthetic-only', 'two_factor_enabled' => $twoFactor]);
    }

    private function data(User $user, string $password = 'synthetic-only'): LoginData
    {
        return new LoginData($user->email, $password, 'Synthetic device');
    }

    public function test_completed_password_login_issues_family_and_strict_exchange(): void
    {
        $user = $this->owner(false);
        $auth = app(DeviceSessionAuthentication::class);
        $pair = $auth->login($this->data($user));
        self::assertFalse($pair['two_factor_required']);
        self::assertSame(1, $pair['generation']);
        $this->assertDatabaseHas('device_sessions', ['id' => $pair['session_id'], 'user_id' => $user->id, 'device_label' => 'Synthetic device']);
        $next = $auth->refresh($user->withAccessToken(PersonalAccessToken::findToken($pair['refresh_token'])), $pair['refresh_token']);
        self::assertSame(2, $next['generation']);
        $auth->revoke($user->withAccessToken(PersonalAccessToken::findToken($next['access_token'])), $next['access_token']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseCount('device_credential_consumptions', 4);
    }

    public function test_pending_challenge_is_distinct_and_can_complete_only_once(): void
    {
        $user = $this->owner(true);
        $auth = app(DeviceSessionAuthentication::class);
        $pending = $auth->login($this->data($user));
        self::assertTrue($pending['two_factor_required']);
        self::assertArrayNotHasKey('access_token', $pending);
        self::assertArrayNotHasKey('refresh_token', $pending);
        $this->assertDatabaseCount('device_sessions', 0);
        $token = PersonalAccessToken::findToken($pending['challenge_token']);
        self::assertSame([DeviceSessionAuthentication::CHALLENGE_ABILITY], $token->abilities);
        $code = Cache::get('2fa_code_'.$user->id.'_'.$token->id);
        self::assertIsString($code);
        try {
            app(AuthService::class)->verifyTwoFactor($user->withAccessToken($token), $code);
            self::fail('Candidate challenge admitted by legacy exchange.');
        } catch (AuthenticationException) {
            $this->assertDatabaseCount('device_sessions', 0);
        }
        try {
            $auth->complete($user->withAccessToken($token), $pending['challenge_token'], 'invalid');
            self::fail('Invalid challenge completed.');
        } catch (AuthenticationException) {
            $this->assertDatabaseCount('device_sessions', 0);
        }
        $pair = $auth->complete($user->withAccessToken($token), $pending['challenge_token'], $code);
        self::assertFalse($pair['two_factor_required']);
        $this->assertDatabaseHas('device_sessions', ['id' => $pair['session_id'], 'user_id' => $user->id, 'device_label' => 'Synthetic device']);
        self::assertNull(PersonalAccessToken::findToken($pending['challenge_token']));
        $this->assertDatabaseCount('personal_access_tokens', 2);
        $this->expectException(AuthenticationException::class);
        $auth->complete($user->withAccessToken($token), $pending['challenge_token'], $code);
    }

    public function test_legacy_or_foreign_or_expired_challenge_never_issues_family(): void
    {
        $owner = $this->owner(true);
        $other = $this->owner(true);
        $auth = app(DeviceSessionAuthentication::class);
        $pending = $auth->login($this->data($owner));
        $token = PersonalAccessToken::findToken($pending['challenge_token']);
        $code = Cache::get('2fa_code_'.$owner->id.'_'.$token->id);
        $legacy = app(AuthService::class)->login($this->data($owner));
        $legacyToken = PersonalAccessToken::findToken($legacy->access_token);
        foreach ([
            [$other->withAccessToken($token), $pending['challenge_token']],
            [$owner->withAccessToken($legacyToken), $legacy->access_token],
            [$owner->withAccessToken($token), $token->id.'|synthetic-wrong-secret'],
        ] as [$user, $bearer]) {
            try {
                $auth->complete($user, $bearer, $code);
                self::fail('Invalid challenge admitted.');
            } catch (AuthenticationException) {
                $this->assertDatabaseCount('device_sessions', 0);
            }
        }
        $this->travel(6)->minutes();
        $this->expectException(AuthenticationException::class);
        $auth->complete($owner->withAccessToken($token), $pending['challenge_token'], $code);
    }

    public function test_wrong_password_never_issues_any_credential(): void
    {
        $user = $this->owner(false);
        try {
            app(DeviceSessionAuthentication::class)->login($this->data($user, 'synthetic-wrong'));
            self::fail('Invalid password admitted.');
        } catch (AuthenticationException) {
            $this->assertDatabaseCount('device_sessions', 0);
            $this->assertDatabaseCount('personal_access_tokens', 0);
        }
    }
}
