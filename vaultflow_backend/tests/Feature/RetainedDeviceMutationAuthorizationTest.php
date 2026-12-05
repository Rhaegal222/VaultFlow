<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\DeviceSessionService;
use App\Services\Auth\RetainedDeviceMutationAuthorization;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\TransientToken;
use LogicException;
use Tests\TestCase;

final class RetainedDeviceMutationAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_access_context_only_and_recheck_after_rotation(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $service = app(DeviceSessionService::class);
        $guard = app(RetainedDeviceMutationAuthorization::class);
        $pair = $service->issue($owner, 'Synthetic retained device');
        $access = PersonalAccessToken::findToken($pair['access_token']);
        $refresh = PersonalAccessToken::findToken($pair['refresh_token']);
        $owner->withAccessToken($access);
        $first = $guard->authorize($owner, $pair['access_token']);
        self::assertSame($owner->id, $first->ownerId);
        self::assertSame($pair['session_id'], $first->sessionId);
        self::assertSame(1, $first->generation);
        self::assertSame('access', $first->role);
        self::assertEquals($first, $guard->authorize($owner, $pair['access_token']));

        $this->assertDenied(fn () => $guard->authorize($other->withAccessToken($access), $pair['access_token']));
        $this->assertDenied(fn () => $guard->authorize($owner->withAccessToken($refresh), $pair['refresh_token']));
        $this->assertDenied(fn () => $guard->authorize($owner->withAccessToken(new TransientToken), $pair['access_token']));
        $legacy = $owner->createToken('Synthetic legacy', ['*'], now()->addHour());
        $this->assertDenied(fn () => $guard->authorize($owner->withAccessToken($legacy->accessToken), $legacy->plainTextToken));
        $this->assertDenied(fn () => $guard->authorize($owner->withAccessToken($access), $access->id.'|synthetic-wrong'));

        $next = $service->rotate($owner->withAccessToken($refresh));
        $this->assertDenied(fn () => $guard->authorize($owner->withAccessToken($access), $pair['access_token']));
        $owner->withAccessToken(PersonalAccessToken::findToken($next['access_token']));
        self::assertSame(2, $guard->authorize($owner, $next['access_token'])->generation);
        $service->revokeCurrentFamily($owner);
        $this->assertDenied(fn () => $guard->authorize($owner, $next['access_token']));
    }

    public function test_expiry_rechecked_and_nested_boundary_denied(): void
    {
        $owner = User::factory()->create();
        $pair = app(DeviceSessionService::class)->issue($owner, 'Synthetic expiry device');
        $owner->withAccessToken(PersonalAccessToken::findToken($pair['access_token']));
        $guard = app(RetainedDeviceMutationAuthorization::class);
        self::assertSame(1, DB::transactionLevel());
        self::assertSame('access', $guard->authorize($owner, $pair['access_token'])->role);
        try {
            DB::transaction(fn () => $guard->authorize($owner, $pair['access_token']));
            self::fail('Nested savepoint admitted as the retained boundary.');
        } catch (LogicException $error) {
            self::assertSame('Mutation authorization requires the owning outer PostgreSQL transaction.', $error->getMessage());
        }

        try {
            $this->travel(31)->days();
            $this->assertDenied(fn () => $guard->authorize($owner, $pair['access_token']));
        } finally {
            $this->travelBack();
        }
    }

    private function assertDenied(callable $attempt): void
    {
        try {
            $attempt();
            self::fail('Invalid mutation authorization admitted.');
        } catch (AuthenticationException) {
            self::assertTrue(true);
        }
    }
}
