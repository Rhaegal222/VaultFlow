<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\AuthService;
use App\Services\Auth\PasswordRecoveryAdmission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class PasswordRecoveryAdmissionTest extends TestCase
{
    // Admission/queue must commit independently at root level. Reuse the
    // existing P6 disposable PostgreSQL lease, not RefreshDatabase savepoints.
    private function isolated(\Closure $scenario): void
    {
        \Tests\Support\SyntheticPostgresDatabase::run(function () use ($scenario): void {
            self::assertSame(\Tests\Support\SyntheticPostgresDatabase::current(),
                \Illuminate\Support\Facades\DB::selectOne('SELECT current_database() AS name')->name);
            self::assertSame(0, \Illuminate\Support\Facades\DB::transactionLevel());
            $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
            $scenario();
            self::assertSame(0, \Illuminate\Support\Facades\DB::transactionLevel());
            self::assertFalse(\Illuminate\Support\Facades\DB::connection()->getPdo()->inTransaction());
        });
    }

    private const TABLE = 'password_recovery_rate_buckets';

    public function test_account_budget_is_shared_across_origins_and_case_without_account_lookup(): void
    {
        $this->isolated(function (): void {
            $admission = app(PasswordRecoveryAdmission::class);
            for ($i = 1; $i <= 5; $i++) {
                self::assertTrue($admission->admit('reset', 'synthetic@example.test', '192.0.2.'.$i));
            }
            self::assertFalse($admission->admit('reset', 'SYNTHETIC@example.test', '192.0.2.6'));
            self::assertTrue($admission->admit('reset', 'other@example.test', '192.0.2.6'));
            foreach (DB::table(self::TABLE)->pluck('bucket') as $bucket) {
                self::assertTrue($bucket === 'global' || preg_match('/^[0-9a-f]{64}$/D', $bucket) === 1);
            }
            DB::table(self::TABLE)->where('bucket', '<>', 'global')->update(['expires_at' => 0]);
            self::assertTrue($admission->admit('reset', 'synthetic@example.test', '192.0.2.6'));
        });
    }

    public function test_origin_budget_is_shared_across_actions_and_ipv6_prefix(): void
    {
        $this->isolated(function (): void {
            $admission = app(PasswordRecoveryAdmission::class);
            for ($i = 1; $i <= 10; $i++) {
                self::assertTrue($admission->admit($i % 2 ? 'reset' : 'forgot',
                    'synthetic-'.$i.'@example.test', '2001:db8:1:2::'.dechex($i)));
            }
            self::assertFalse($admission->admit('reset', 'other@example.test', '2001:db8:1:2::abcd'));
            self::assertTrue($admission->admit('reset', 'other@example.test', '2001:db8:1:3::abcd'));
        });
    }

    public function test_forgot_quota_and_denial_do_not_depend_on_account_existence(): void
    {
        $this->isolated(function (): void {
            $owner = User::factory()->create();
            $this->mock(AuthService::class, function ($mock): void {
                $mock->shouldReceive('forgotPassword')->twice()
                    ->andReturn(Password::RESET_LINK_SENT, Password::INVALID_USER);
            });
            $first = $this->postJson('/api/v1/auth/forgot-password', ['email' => $owner->email])->assertOk();
            $second = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'absent@example.test'])->assertOk();
            self::assertSame($first->json(), $second->json());
            $a = $this->postJson('/api/v1/auth/forgot-password', ['email' => $owner->email])->assertStatus(429);
            $b = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'absent@example.test'])->assertStatus(429);
            self::assertSame($a->json(), $b->json());
            foreach ([$a, $b] as $response) {
                $response->assertHeader('Retry-After', '60')->assertHeader('Pragma', 'no-cache')
                    ->assertJsonPath('errors.code', 'AUTH_RECOVERY_THROTTLED');
                self::assertTrue($response->headers->hasCacheControlDirective('private'));
                self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
            }
            $this->assertDatabaseCount('jobs', 2);
            for ($i = 0; $i < 2; $i++) {
                $job = \Illuminate\Support\Facades\Queue::connection('database')->pop();
                self::assertNotNull($job);
                $job->fire();
            }
            $this->assertDatabaseCount('jobs', 0);
        });
    }

    public function test_storage_failure_is_fail_closed_before_both_broker_calls(): void
    {
        $this->isolated(function (): void {
            $this->mock(AuthService::class, function ($mock): void {
                $mock->shouldReceive('forgotPassword')->never();
                $mock->shouldReceive('resetPassword')->never();
            });
            Schema::drop(self::TABLE);
            foreach (['forgot-password', 'reset-password'] as $action) {
                $response = $this->postJson('/api/v1/auth/'.$action, ['email' => 'synthetic@example.test'])
                    ->assertStatus(500)->assertJsonPath('errors.code', 'AUTH_UNAVAILABLE');
                self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
                $response->assertDontSee(self::TABLE);
            }
        });
    }

    public function test_global_budget_bounds_distinct_account_and_origin_buckets(): void
    {
        $this->isolated(function (): void {
            $admission = app(PasswordRecoveryAdmission::class);
            for ($i = 1; $i <= 60; $i++) {
                self::assertTrue($admission->admit('reset', 'synthetic-'.$i.'@example.test', '192.0.2.'.$i));
            }
            self::assertFalse($admission->admit('reset', 'different@example.test', '192.0.2.61'));
            self::assertSame(121, DB::table(self::TABLE)->count());
            DB::table(self::TABLE)->update(['expires_at' => 0]);
            self::assertTrue($admission->admit('reset', 'different@example.test', '192.0.2.61'));
            self::assertSame(3, DB::table(self::TABLE)->count());
        });
    }

    public function test_unsupported_delivery_store_does_not_fall_back_to_sync_or_lookup(): void
    {
        $this->isolated(function (): void {
            $owner = User::factory()->create();
            $this->mock(AuthService::class, function ($mock): void {
                $mock->shouldReceive('forgotPassword')->never();
            });
            config(['queue.connections.database.driver' => 'sync']);
            $responses = [];
            foreach ([$owner->email, 'absent@example.test'] as $email) {
                $response = $this->postJson('/api/v1/auth/forgot-password', ['email' => $email])
                    ->assertStatus(500)->assertJsonPath('errors.code', 'AUTH_UNAVAILABLE');
                self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
                $responses[] = $response->json();
            }
            self::assertSame($responses[0], $responses[1]);
            $this->assertDatabaseCount('jobs', 0);
            $this->assertDatabaseCount('password_reset_tokens', 0);
        });
    }

    public function test_stale_delivery_job_does_not_generate_a_new_proof(): void
    {
        $this->isolated(function (): void {
            $auth = $this->mock(AuthService::class, function ($mock): void {
                $mock->shouldReceive('forgotPassword')->never();
            });
            $epoch = (int) DB::selectOne('SELECT floor(extract(epoch from clock_timestamp()))::bigint AS epoch')->epoch;
            (new \App\Jobs\DeliverPasswordRecovery('synthetic@example.test', $epoch - 60))->handle($auth);
            $this->assertDatabaseCount('password_reset_tokens', 0);
        });
    }

    public function test_pruning_removes_only_expired_pseudonyms_without_resetting_global_budget(): void
    {
        $this->isolated(function (): void {
            $admission = app(PasswordRecoveryAdmission::class);
            self::assertTrue($admission->admit('reset', 'synthetic@example.test', '192.0.2.1'));
            DB::table(self::TABLE)->where('bucket', '<>', 'global')->update(['expires_at' => 0]);
            self::assertSame(2, $admission->pruneExpired());
            self::assertSame(1, DB::table(self::TABLE)->count());
            self::assertSame(1, (int) DB::table(self::TABLE)->where('bucket', 'global')->value('attempts'));
        });
    }

    public function test_durable_delivery_invokes_real_broker_and_reset_consumes_proof_once(): void
    {
        $this->isolated(function (): void {
            config(['session.driver' => 'database', 'session.connection' => null, 'session.table' => 'sessions']);
            \Illuminate\Support\Facades\Notification::fake();
            $owner = User::factory()->create(['password' => 'Synthetic-old-2026!']);
            $token = $owner->createToken('Synthetic legacy access', ['*'], now()->addHour());
            $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => $owner->email])->assertOk();
            $unknown = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'absent@example.test'])->assertOk();
            self::assertSame($known->json(), $unknown->json());
            $this->assertDatabaseCount('jobs', 2);
            $this->assertDatabaseCount('password_reset_tokens', 0);
            foreach (DB::table('jobs')->pluck('payload') as $payload) {
                $data = json_decode($payload, true, 16, JSON_THROW_ON_ERROR);
                self::assertFalse(str_starts_with($data['data']['command'], 'O:'));
                self::assertStringNotContainsString($owner->email, $payload);
            }
            for ($i = 0; $i < 2; $i++) {
                $job = \Illuminate\Support\Facades\Queue::connection('database')->pop();
                self::assertNotNull($job);
                $job->fire();
            }
            $this->assertDatabaseCount('jobs', 0);
            $this->assertDatabaseCount('password_reset_tokens', 1);
            $proof = null;
            \Illuminate\Support\Facades\Notification::assertSentTo($owner,
                \Illuminate\Auth\Notifications\ResetPassword::class, function ($notification) use (&$proof): bool {
                    $proof = $notification->token;
                    return is_string($proof) && $proof !== '';
                });
            self::assertIsString($proof);
            $input = ['email' => $owner->email, 'token' => $proof,
                'password' => 'Synthetic-new-2026!', 'password_confirmation' => 'Synthetic-new-2026!'];
            $this->postJson('/api/v1/auth/reset-password', $input)->assertOk();
            $this->postJson('/api/v1/auth/reset-password', $input)->assertStatus(400)
                ->assertJsonPath('errors.code', 'AUTH_RECOVERY_INVALID');
            self::assertTrue(\Illuminate\Support\Facades\Hash::check($input['password'], $owner->fresh()->password));
            self::assertNull(\Laravel\Sanctum\PersonalAccessToken::findToken($token->plainTextToken));
            $this->assertDatabaseCount('password_reset_tokens', 0);
        });
    }
}
