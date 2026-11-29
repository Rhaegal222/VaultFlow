<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Tests\TestCase;

class ReverbHttpAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'synthetic-public-key',
            'broadcasting.connections.reverb.secret' => 'synthetic-test-secret',
            'broadcasting.connections.reverb.app_id' => 'synthetic-app',
        ]);

        require base_path('routes/channels.php');
    }

    private function payload(User $owner): array
    {
        return [
            'socket_id' => '123.456',
            'channel_name' => 'private-App.Models.User.'.$owner->getKey(),
        ];
    }

    public function test_valid_bearer_token_can_authorize_own_channel(): void
    {
        $owner = User::factory()->create();
        $token = $owner->createToken('test', ['*'], now()->addHour());

        $this->withToken($token->plainTextToken)
            ->postJson('/broadcasting/auth', $this->payload($owner))
            ->assertOk()->assertJsonStructure(['auth']);
    }

    public function test_expired_bearer_token_is_denied(): void
    {
        $owner = User::factory()->create();
        $token = $owner->createToken('test', ['*'], now()->subMinute());

        $this->withToken($token->plainTextToken)
            ->postJson('/broadcasting/auth', $this->payload($owner))
            ->assertUnauthorized();
    }

    public function test_revoked_bearer_token_is_denied(): void
    {
        $owner = User::factory()->create();
        $token = $owner->createToken('test', ['*'], now()->addHour());
        $token->accessToken->delete();

        $this->withToken($token->plainTextToken)
            ->postJson('/broadcasting/auth', $this->payload($owner))
            ->assertUnauthorized();
    }

    public function test_invalid_bearer_token_is_denied(): void
    {
        $owner = User::factory()->create();

        $this->withToken('invalid-synthetic-test-value')
            ->postJson('/broadcasting/auth', $this->payload($owner))
            ->assertUnauthorized();
    }

    public function test_anonymous_request_is_denied(): void
    {
        $owner = User::factory()->create();

        $this->postJson('/broadcasting/auth', $this->payload($owner))
            ->assertUnauthorized();
    }

    public function test_pending_two_factor_bearer_token_is_denied(): void
    {
        $owner = User::factory()->create();
        $token = $owner->createToken('test', ['issue:2fa'], now()->addHour());

        $this->withToken($token->plainTextToken)
            ->postJson('/broadcasting/auth', $this->payload($owner))
            ->assertForbidden();
    }

    public function test_full_bearer_token_cannot_authorize_another_users_channel(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $token = $other->createToken('test', ['*'], now()->addHour());

        $this->withToken($token->plainTextToken)
            ->postJson('/broadcasting/auth', $this->payload($owner))
            ->assertForbidden();
    }
}
