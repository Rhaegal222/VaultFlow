<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_and_access_protected_route()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        // 1. Login
        $response = $this->postJson('/api/v1/web/login', [
            'email' => 'test@example.com',
            'password' => 'password',
            'device_name' => 'test-device',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => ['access_token', 'token_type', 'user']
            ]);

        $token = $response->json('data.access_token');

        // 2. Access Protected Route
        $expenseResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/web/car-expenses', [
                'type' => 'fixed',
                'amount' => 50,
                'description' => 'Test',
                'date' => '2025-01-01',
            ]);

        $expenseResponse->assertStatus(200);

        // 3. Logout
        $logoutResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/web/logout');

        $logoutResponse->assertStatus(200);
    }

    public function test_login_fails_with_invalid_credentials()
    {
        $response = $this->postJson('/api/v1/web/login', [
            'email' => 'wrong@example.com',
            'password' => 'wrong',
        ]);

        $response->assertStatus(401); // AuthenticationException is 401
    }
}
