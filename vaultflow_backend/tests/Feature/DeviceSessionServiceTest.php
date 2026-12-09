<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\DeviceSessionService;
use App\Services\Auth\ConsumedDeviceCredential;
use Illuminate\Database\QueryException;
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

    public function test_reused_refresh_token_revokes_entire_family(): void
    {
        $user = User::factory()->create();
        $service = new DeviceSessionService;
        $first = $service->issue($user, 'Synthetic device A');
        $second = $service->issue($user, 'Synthetic device B');
        $oldRefresh = $this->bearer($first['refresh_token']);
        $next = $service->rotate($user->withAccessToken($oldRefresh));
        $nextRefresh = $this->bearer($next['refresh_token']);
        self::assertNotNull(PersonalAccessToken::findToken($next['refresh_token']));

        try {
            $service->rotate($user->withAccessToken($oldRefresh));
            self::fail('Reused refresh token accepted.');
        } catch (AuthenticationException) {
            // Expected: reuse is denied and the family is revoked.
        }

        self::assertNotNull(DB::table('device_sessions')->where('id', $first['session_id'])->value('revoked_at'));
        self::assertNull(PersonalAccessToken::findToken($next['refresh_token']));
        self::assertNull(PersonalAccessToken::findToken($next['access_token']));
        $this->assertDatabaseHas('device_credential_consumptions', ['session_id' => $first['session_id'], 'generation' => 1, 'role' => 'refresh', 'reason' => 'rotated']);
        $this->assertDatabaseHas('device_credential_consumptions', ['session_id' => $first['session_id'], 'generation' => 2, 'role' => 'refresh', 'reason' => 'revoked']);
        // The other family is untouched.
        self::assertNotNull(PersonalAccessToken::findToken($second['refresh_token']));
        self::assertNull(DB::table('device_sessions')->where('id', $second['session_id'])->value('revoked_at'));
        // The legitimate post-rotation credential is denied once the family is revoked.
        try {
            $service->rotate($user->withAccessToken($nextRefresh));
            self::fail('Rotation accepted after reuse-triggered revocation.');
        } catch (AuthenticationException) {
            // Expected: containment holds.
        }
    }

    public function test_second_legitimate_rotation_still_succeeds(): void
    {
        $user = User::factory()->create();
        $service = new DeviceSessionService;
        $first = $service->issue($user, 'Synthetic device A');
        $next = $service->rotate($user->withAccessToken($this->bearer($first['refresh_token'])));
        $third = $service->rotate($user->withAccessToken($this->bearer($next['refresh_token'])));
        self::assertSame($first['session_id'], $third['session_id']);
        $this->assertDatabaseHas('device_sessions', ['id' => $first['session_id'], 'generation' => 3]);
        self::assertNull(DB::table('device_sessions')->where('id', $first['session_id'])->value('revoked_at'));
    }

    public function test_reused_access_token_revokes_family_when_presented_for_revocation(): void
    {
        $user = User::factory()->create();
        $service = new DeviceSessionService;
        $first = $service->issue($user, 'Synthetic device A');
        $second = $service->issue($user, 'Synthetic device B');
        $oldAccess = $this->bearer($first['access_token']);
        $service->rotate($user->withAccessToken($this->bearer($first['refresh_token'])));
        try {
            $service->revokeCurrentFamily($user->withAccessToken($oldAccess));
            self::fail('Reused access token accepted.');
        } catch (AuthenticationException) {
            // Expected: reuse is denied and the family is revoked.
        }
        self::assertNotNull(DB::table('device_sessions')->where('id', $first['session_id'])->value('revoked_at'));
        self::assertNull(DB::table('device_sessions')->where('id', $second['session_id'])->value('revoked_at'));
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

    public function test_consumption_proof_is_exact_and_never_authenticates(): void
    {
        $user = User::factory()->create();
        $service = new DeviceSessionService;
        $history = new ConsumedDeviceCredential;
        $first = $service->issue($user, 'Synthetic device');
        $old = $this->bearer($first['refresh_token']);
        self::assertFalse($history->recognizes($first['refresh_token']));
        $next = $service->rotate($user->withAccessToken($old));
        self::assertTrue($history->recognizes($first['refresh_token']));
        self::assertTrue($history->recognizes($first['access_token']));
        self::assertFalse($history->recognizes($next['refresh_token']));
        self::assertFalse($history->recognizes($old->id.'|synthetic-wrong-secret'));
        self::assertFalse($history->recognizes('9223372036854775808|synthetic'));
        self::assertFalse($history->recognizes(str_repeat('x', 513)));
        self::assertFalse($history->recognizes('malformed'));
        $row = DB::table('device_credential_consumptions')->where('token_id', $old->id)->first();
        self::assertSame('rotated', $row->reason);
        self::assertSame('refresh', $row->role);
        self::assertNotSame($old->token, $row->proof_digest);
        self::assertSame(ConsumedDeviceCredential::digest($old->token), $row->proof_digest);
        try {
            DB::transaction(fn () => DB::table('device_credential_consumptions')->where('token_id', $old->id)->update(['reason' => 'revoked']));
            self::fail('Consumption history changed.');
        } catch (QueryException $error) {
            self::assertSame('23514', (string) $error->getCode());
        }
        $service->revokeCurrentFamily($user->withAccessToken($this->bearer($next['access_token'])));
        $this->assertDatabaseCount('device_credential_consumptions', 4);
        $this->assertDatabaseHas('device_credential_consumptions', ['session_id' => $first['session_id'], 'generation' => 2, 'role' => 'refresh', 'reason' => 'revoked']);
        self::assertTrue($history->recognizes($next['refresh_token']));
        self::assertNull(PersonalAccessToken::findToken($next['refresh_token']));
        $this->travel(15)->days();
        self::assertFalse($history->recognizes($first['refresh_token']));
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
