<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\AuthService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Password;
use RuntimeException;
use Tests\TestCase;

final class AuthResponseSafetyTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    public function test_unexpected_and_denied_login_exceptions_have_fixed_safe_responses(): void
    {
        $this->mock(AuthService::class, function ($mock): void {
            $mock->shouldReceive('login')->once()->andThrow(new RuntimeException('synthetic internal marker', 987654));
            $mock->shouldReceive('login')->once()->andThrow(new AuthenticationException('synthetic denial marker'));
        });
        $input = ['email' => 'synthetic@example.test', 'password' => 'synthetic-only'];
        $this->postJson('/api/v1/auth/login', $input)->assertStatus(500)
            ->assertJsonPath('errors.code', 'AUTH_UNAVAILABLE')->assertJsonPath('message', __('auth.service_unavailable'))
            ->assertHeader('Pragma', 'no-cache')->assertDontSee('synthetic internal marker')->assertDontSee('987654');
        $this->postJson('/api/v1/auth/login', $input)->assertUnauthorized()
            ->assertJsonPath('errors.code', 'AUTH_DENIED')->assertJsonPath('message', __('auth.login_failed'))
            ->assertDontSee('synthetic denial marker');
    }

    public function test_recovery_request_response_does_not_distinguish_broker_account_status(): void
    {
        $this->mock(AuthService::class, function ($mock): void {
            $mock->shouldReceive('forgotPassword')->times(3)
                ->andReturn(Password::RESET_LINK_SENT, Password::INVALID_USER, Password::RESET_THROTTLED);
        });
        $first = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'synthetic-a@example.test'])->assertOk();
        $second = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'synthetic-b@example.test'])->assertOk();
        $third = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'synthetic-c@example.test'])->assertOk();
        self::assertSame($first->json(), $second->json());
        self::assertSame($first->json(), $third->json());
        $third->assertHeader('Pragma', 'no-cache');
        // Actual database jobs exist before any broker invocation; no address
        // or reset proof is present in cleartext in the queued payload.
        $this->assertDatabaseCount('jobs', 3);
        foreach (\Illuminate\Support\Facades\DB::table('jobs')->pluck('payload') as $payload) {
            self::assertStringNotContainsString('@example.test', $payload);
        }
        for ($i = 0; $i < 3; $i++) {
            $job = \Illuminate\Support\Facades\Queue::connection('database')->pop();
            self::assertNotNull($job);
            $job->fire();
        }
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_reset_failure_does_not_disclose_broker_or_exception_detail(): void
    {
        $this->mock(AuthService::class, function ($mock): void {
            $mock->shouldReceive('resetPassword')->once()->andReturn(Password::INVALID_USER);
            $mock->shouldReceive('resetPassword')->once()->andReturn(Password::INVALID_TOKEN);
            $mock->shouldReceive('resetPassword')->once()->andThrow(new RuntimeException('synthetic private marker'));
        });
        $input = ['email' => 'synthetic@example.test', 'token' => 'synthetic-only', 'password' => 'Synthetic-example-123!', 'password_confirmation' => 'Synthetic-example-123!'];
        $first = $this->postJson('/api/v1/auth/reset-password', $input)->assertStatus(400)->assertJsonPath('errors.code', 'AUTH_RECOVERY_INVALID');
        $second = $this->postJson('/api/v1/auth/reset-password', $input)->assertStatus(400);
        self::assertSame($first->json(), $second->json());
        $this->postJson('/api/v1/auth/reset-password', $input)->assertStatus(500)->assertDontSee('synthetic private marker');
    }
}
