<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_without_2fa()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'two_factor_enabled' => false,
        ]);

        $response = $this->postJson('/api/v1/web/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password',
            'device_name' => 'test-device',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['access_token', 'refresh_token', 'expires_in', 'user']
            ]);
    }

    public function test_user_login_with_2fa_returns_pending()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'two_factor_enabled' => true,
        ]);

        $response = $this->postJson('/api/v1/web/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $response->assertStatus(202)
            ->assertJson([
                'success' => true,
                'data' => [
                    'two_factor_required' => true,
                ]
            ]);
    }

    public function test_login_fails_with_invalid_credentials()
    {
        $response = $this->postJson('/api/v1/web/auth/login', [
            'email' => 'wrong@example.com',
            'password' => 'wrong',
        ]);

        $response->assertStatus(401);
    }

    public function test_protected_route_requires_auth()
    {
        $response = $this->getJson('/api/v1/web/me');

        $response->assertStatus(401);
    }

    public function test_user_can_access_protected_route_after_login()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'two_factor_enabled' => false,
        ]);

        $loginResponse = $this->postJson('/api/v1/web/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $token = $loginResponse->json('data.access_token');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/web/me');

        $response->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_user_can_logout()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'two_factor_enabled' => false,
        ]);

        $loginResponse = $this->postJson('/api/v1/web/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $token = $loginResponse->json('data.access_token');

        $logoutResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/web/auth/logout');

        $logoutResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', __('auth.logout_success'));
    }

    public function test_user_can_refresh_token()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'two_factor_enabled' => false,
        ]);

        $loginResponse = $this->postJson('/api/v1/web/auth/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $refreshToken = $loginResponse->json('data.refresh_token');

        $refreshResponse = $this->withHeader('Authorization', 'Bearer ' . $refreshToken)
            ->postJson('/api/v1/web/auth/refresh');

        $refreshResponse->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['access_token', 'expires_in']
            ]);
    }
}
