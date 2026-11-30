<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\DeviceSessionService;
use App\Services\AuthService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\TransientToken;
use Tests\TestCase;

final class LegacyDeviceExchangeIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function exchange(string $route, string $token): \Illuminate\Testing\TestResponse
    {
        app('auth')->forgetGuards();

        return $this->withToken($token)->postJson('/api/v1/auth/'.$route);
    }

    public function test_new_family_credentials_cannot_use_legacy_refresh_or_logout(): void
    {
        $owner = User::factory()->create();
        $service = new DeviceSessionService;
        $pair = $service->issue($owner, 'Synthetic device');
        $this->exchange('refresh', $pair['refresh_token'])->assertUnauthorized()->assertJsonPath('errors.code', 'AUTH_DENIED');
        $this->exchange('logout', $pair['access_token'])->assertUnauthorized()->assertJsonPath('errors.code', 'AUTH_DENIED');
        $this->assertDatabaseCount('personal_access_tokens', 2);
        $this->assertDatabaseCount('device_session_credentials', 2);
        $this->assertDatabaseCount('device_credential_consumptions', 0);
        $this->assertDatabaseHas('device_sessions', ['id' => $pair['session_id'], 'generation' => 1, 'revoked_at' => null]);
        $next = $service->rotate($owner->withAccessToken(PersonalAccessToken::findToken($pair['refresh_token'])));
        $this->exchange('refresh', $pair['refresh_token'])->assertUnauthorized();
        $this->exchange('refresh', $next['refresh_token'])->assertUnauthorized();
        $this->exchange('logout', $next['access_token'])->assertUnauthorized();
        $this->assertDatabaseCount('personal_access_tokens', 2);
        $this->assertDatabaseCount('device_credential_consumptions', 2);
        $this->assertDatabaseHas('device_sessions', ['id' => $pair['session_id'], 'generation' => 2, 'revoked_at' => null]);
    }

    public function test_existing_unbound_exchange_keeps_legacy_response_and_cannot_touch_family(): void
    {
        $owner = User::factory()->create();
        $pair = (new DeviceSessionService)->issue($owner, 'Synthetic device');
        // Names are not a trusted discriminator; even a colliding display name remains unbound.
        $refresh = $owner->createToken('device_refresh', ['issue-access-token'], now()->addHour());
        $response = $this->exchange('refresh', $refresh->plainTextToken)->assertOk()
            ->assertJsonPath('data.refresh_token', null);
        $access = $response->json('data.access_token');
        $this->exchange('logout', $access)->assertOk();
        self::assertNull(PersonalAccessToken::findToken($access));
        self::assertNotNull(PersonalAccessToken::findToken($refresh->plainTextToken));
        self::assertNotNull(PersonalAccessToken::findToken($pair['access_token']));
        self::assertNotNull(PersonalAccessToken::findToken($pair['refresh_token']));
        $this->assertDatabaseCount('device_session_credentials', 2);
        $this->assertDatabaseCount('device_credential_consumptions', 0);
    }

    public function test_stale_foreign_transient_and_mixed_legacy_contexts_are_denied(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $auth = app(AuthService::class);
        $deleted = $owner->createToken('synthetic', ['issue-access-token'], now()->addHour())->accessToken;
        $deleted->delete();
        $foreign = $other->createToken('synthetic', ['issue-access-token'], now()->addHour())->accessToken;
        $mixed = $owner->createToken('synthetic', ['issue-access-token', 'issue:2fa'], now()->addHour())->accessToken;
        foreach ([$deleted, $foreign, $mixed, new TransientToken] as $token) {
            try {
                $auth->refresh($owner->withAccessToken($token));
                self::fail('Invalid legacy context admitted.');
            } catch (AuthenticationException) {
                $this->assertDatabaseCount('personal_access_tokens', 2);
            }
        }
        try {
            $auth->logout($owner->withAccessToken(new TransientToken));
            self::fail('Transient logout admitted.');
        } catch (AuthenticationException) {
            $this->assertDatabaseCount('personal_access_tokens', 2);
        }
    }

    public function test_candidate_pair_contains_generation_and_exact_bounded_deadlines(): void
    {
        $owner = User::factory()->create();
        $service = new DeviceSessionService;
        $pair = $service->issue($owner, 'Synthetic device');
        self::assertSame(1, $pair['generation']);
        $this->assertPairDeadlines($pair);
        $this->travel(20155)->minutes();
        $next = $service->rotate($owner->withAccessToken(PersonalAccessToken::findToken($pair['refresh_token'])));
        self::assertSame($pair['session_id'], $next['session_id']);
        self::assertSame(2, $next['generation']);
        self::assertSame($pair['refresh_expires_at'], $next['refresh_expires_at']);
        self::assertSame($next['access_expires_at'], $next['refresh_expires_at']);
        $this->assertPairDeadlines($next);
        self::assertNull(PersonalAccessToken::findToken($pair['refresh_token']));
    }

    private function assertPairDeadlines(array $pair): void
    {
        foreach (['access', 'refresh'] as $role) {
            $token = PersonalAccessToken::findToken($pair[$role.'_token']);
            self::assertNotNull($token);
            self::assertSame(CarbonImmutable::instance($token->expires_at)->utc()->toIso8601String(), $pair[$role.'_expires_at']);
        }
    }
}
