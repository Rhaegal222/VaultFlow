<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\DeviceSessionService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

final class DeviceSessionTransitionTest extends TestCase
{
    use RefreshDatabase;

    public function test_direct_state_changes_fail_and_normal_rotation_and_revocation_remain_possible(): void
    {
        $user = User::factory()->create();
        $service = new DeviceSessionService;
        $first = $service->issue($user, 'Synthetic device');
        $session = DB::table('device_sessions')->where('id', $first['session_id']);
        $link = DB::table('device_session_credentials')->where('session_id', $first['session_id']);
        $this->reject(fn () => (clone $session)->update(['expires_at' => now()->addMonth()]));
        $this->reject(fn () => (clone $session)->update(['device_label' => 'Rebound']));
        $this->reject(fn () => (clone $session)->update(['revoked_at' => now()]));
        $this->reject(fn () => (clone $link)->delete());
        $this->assertDatabaseCount('device_session_credentials', 2);
        $next = $service->rotate($user->withAccessToken(PersonalAccessToken::findToken($first['refresh_token'])));
        self::assertSame(2, (int) (clone $session)->value('generation'));
        $service->revokeCurrentFamily($user->withAccessToken(PersonalAccessToken::findToken($next['access_token'])));
        $this->assertDatabaseCount('device_session_credentials', 0);
        self::assertNotNull((clone $session)->value('revoked_at'));
        $this->reject(fn () => (clone $session)->update(['revoked_at' => null]));
        $this->reject(fn () => (clone $session)->update(['generation' => 3]));
        $token = $user->createToken('synthetic', ['*'], now()->addMinute())->accessToken;
        $this->reject(fn () => DB::table('device_session_credentials')->insert([
            'session_id' => $first['session_id'], 'token_id' => $token->id, 'role' => 'access',
            'user_id' => $user->id, 'generation' => 2, 'tokenable_type' => $user->getMorphClass(),
            'token_abilities' => $token->getRawOriginal('abilities'),
        ]));
        self::assertNotNull((clone $session)->value('revoked_at'));
        $this->assertDatabaseCount('device_session_credentials', 0);
    }

    private function reject(callable $change): void
    {
        try {
            DB::transaction($change);
            self::fail('Invalid device session transition accepted.');
        } catch (QueryException $error) {
            self::assertSame('23514', (string) $error->getCode());
        }
    }
}
