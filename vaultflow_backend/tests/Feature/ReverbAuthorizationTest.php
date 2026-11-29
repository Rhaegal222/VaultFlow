<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Http\Request;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Tests\TestCase;

class ReverbAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function broadcaster()
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'synthetic-public-key',
            'broadcasting.connections.reverb.secret' => 'synthetic-test-secret',
            'broadcasting.connections.reverb.app_id' => 'synthetic-app',
        ]);

        $driver = Broadcast::connection('reverb');

        // Load the actual application authorization callbacks on this driver.
        require base_path('routes/channels.php');

        return $driver;
    }

    private function authorizeChannel($driver, ?User $user, User $owner)
    {
        $request = Request::create('/broadcasting/auth', 'POST', [
            'socket_id' => '123.456',
            'channel_name' => 'private-App.Models.User.'.$owner->getKey(),
        ]);
        $request->setUserResolver(static fn () => $user);

        return $driver->auth($request);
    }

    public function test_owner_with_full_token_can_authorize_private_channel(): void
    {
        $driver = $this->broadcaster();
        $owner = User::factory()->create();
        Sanctum::actingAs($owner, ['*']);

        $result = $this->authorizeChannel($driver, $owner, $owner);
        $this->assertIsArray($result);
        $this->assertArrayHasKey('auth', $result);
    }

    public function test_cross_user_subscription_is_denied(): void
    {
        $driver = $this->broadcaster();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($other, ['*']);

        $this->expectException(AccessDeniedHttpException::class);
        $this->authorizeChannel($driver, $other, $owner);
    }

    public function test_pending_two_factor_token_is_denied(): void
    {
        $driver = $this->broadcaster();
        $owner = User::factory()->create();
        Sanctum::actingAs($owner, ['issue:2fa']);

        $this->expectException(AccessDeniedHttpException::class);
        $this->authorizeChannel($driver, $owner, $owner);
    }

    public function test_unauthenticated_subscription_is_denied(): void
    {
        $driver = $this->broadcaster();
        $owner = User::factory()->create();

        $this->expectException(AccessDeniedHttpException::class);
        $this->authorizeChannel($driver, null, $owner);
    }
}
