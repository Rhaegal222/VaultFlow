<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\DeviceSessionService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

final class DeviceSessionServiceTest extends TestCase
{
    use RefreshDatabase;

    private function bearer(string $value): PersonalAccessToken
    {
        $token = PersonalAccessToken::findToken($value);
        self::assertInstanceOf(PersonalAccessToken::class, $token);

        return $token;
    }

    public function test_rotation_replaces_family_credentials_and_preserves_deadline(): void
    {
        $user = User::factory()->create();
        $service = new DeviceSessionService;
        $first = $service->issue($user, 'Synthetic device A');
        $oldRefresh = $this->bearer($first['refresh_token']);
        $until = DB::table('device_sessions')->where('id', $first['session_id'])->value('expires_at');
        $next = $service->rotate($user->withAccessToken($oldRefresh));
        self::assertSame($first['session_id'], $next['session_id']);
        self::assertNotSame($first['refresh_token'], $next['refresh_token']);
        self::assertNull(PersonalAccessToken::findToken($first['access_token']));
        self::assertNull(PersonalAccessToken::findToken($first['refresh_token']));
        self::assertSame($until, DB::table('device_sessions')->where('id', $first['session_id'])->value('expires_at'));
        $this->assertDatabaseHas('device_sessions', ['id' => $first['session_id'], 'generation' => 2]);
        $this->assertDatabaseCount('device_session_credentials', 2);
        $this->expectException(AuthenticationException::class);
        $service->rotate($user->withAccessToken($oldRefresh));
    }

    public function test_explicit_revocation_isolated_to_selected_family_and_denies_bearer(): void
    {
        $user = User::factory()->create();
        $service = new DeviceSessionService;
        $first = $service->issue($user, 'Synthetic device A');
        $second = $service->issue($user, 'Synthetic device A');
        self::assertNotSame($first['session_id'], $second['session_id']);
        $service->revokeCurrentFamily($user->withAccessToken($this->bearer($first['access_token'])));
        self::assertNull(PersonalAccessToken::findToken($first['refresh_token']));
        self::assertNotNull(DB::table('device_sessions')->where('id', $first['session_id'])->value('revoked_at'));
        self::assertNotNull(PersonalAccessToken::findToken($second['access_token']));
        self::assertNotNull(PersonalAccessToken::findToken($second['refresh_token']));
        $this->withToken($first['access_token'])->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_cross_owner_credential_cannot_rotate_family(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $service = new DeviceSessionService;
        $first = $service->issue($owner, 'Synthetic device');
        try {
            $service->rotate($other->withAccessToken($this->bearer($first['refresh_token'])));
            self::fail('Foreign rotation accepted.');
        } catch (AuthenticationException) {
            $this->assertDatabaseHas('device_sessions', ['id' => $first['session_id'], 'generation' => 1]);
            self::assertNotNull(PersonalAccessToken::findToken($first['refresh_token']));
        }
    }

    public function test_unbound_refresh_and_wrong_role_are_denied(): void
    {
        $user = User::factory()->create();
        $service = new DeviceSessionService;
        $first = $service->issue($user, 'Synthetic device');
        $unbound = $user->createToken('synthetic', ['issue-access-token'], now()->addHour());
        foreach ([$unbound->accessToken, $this->bearer($first['access_token'])] as $token) {
            try {
                $service->rotate($user->withAccessToken($token));
                self::fail('Invalid credential role accepted.');
            } catch (AuthenticationException) {
                $this->assertDatabaseHas('device_sessions', ['id' => $first['session_id'], 'generation' => 1]);
            }
        }
    }

    public function test_expired_family_cannot_rotate_even_with_existing_credential(): void
    {
        $user = User::factory()->create();
        $service = new DeviceSessionService;
        $first = $service->issue($user, 'Synthetic device');
        $refresh = $this->bearer($first['refresh_token']);
        $this->travel(15)->days();
        $this->expectException(AuthenticationException::class);
        $service->rotate($user->withAccessToken($refresh));
    }
}
