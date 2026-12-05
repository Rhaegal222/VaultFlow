<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class ApiAuthorizationBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_routes_are_protected_except_explicit_public_and_token_exchange_contracts(): void
    {
        $public = [
            'POST api/v1/auth/login',
            'POST api/v1/auth/forgot-password',
            'POST api/v1/auth/reset-password',
            'GET api/v1/system/version/check',
            'GET api/v1/reference/tax-brackets',
            'GET api/v1/reference/bank-profiles',
            'GET api/v1/insights',
        ];
        $exchange = [
            'POST api/v1/auth/2fa/verify',
            'POST api/v1/auth/2fa/resend',
            'POST api/v1/auth/refresh',
        ];
        $seen = [];
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/v1/')) {
                continue;
            }
            $middleware = $route->gatherMiddleware();
            foreach ($route->methods() as $method) {
                if ($method === 'HEAD') {
                    continue;
                }
                $key = $method.' '.$route->uri();
                $seen[] = $key;
                if (in_array($key, $public, true)) {
                    self::assertNotContains('auth:sanctum', $middleware, $key);
                    continue;
                }
                self::assertContains('auth:sanctum', $middleware, $key);
                if (in_array($key, $exchange, true)) {
                    self::assertNotContains('two-factor', $middleware, $key);
                    continue;
                }
                self::assertContains('two-factor', $middleware, $key);
                $resolved = app('router')->gatherRouteMiddleware($route);
                $gate = array_search(EnsureTwoFactorVerified::class, $resolved, true);
                $binding = array_search(SubstituteBindings::class, $resolved, true);
                self::assertIsInt($gate, $key);
                if ($binding !== false) {
                    self::assertLessThan($binding, $gate, $key);
                }
            }
        }
        foreach (array_merge($public, $exchange) as $key) {
            self::assertContains($key, $seen, 'Reviewed exception route missing: '.$key);
        }
        self::assertNotContains('POST api/v1/system/version/update', $seen);
    }

    public static function limitedCases(): array
    {
        return [
            'pending existing' => ['issue:2fa', true, 'GET'],
            'pending absent' => ['issue:2fa', false, 'GET'],
            'refresh existing' => ['issue-access-token', true, 'GET'],
            'refresh absent' => ['issue-access-token', false, 'GET'],
            'pending delete absent' => ['issue:2fa', false, 'DELETE'],
            'refresh delete existing' => ['issue-access-token', true, 'DELETE'],
        ];
    }

    #[DataProvider('limitedCases')]
    public function test_limited_token_is_denied_before_asset_model_binding(string $ability, bool $exists, string $method): void
    {
        $owner = User::factory()->create();
        $caller = User::factory()->create(['two_factor_enabled' => true]);
        $asset = Asset::create([
            'user_id' => $owner->id, 'name' => 'Synthetic account', 'type' => 'CASH',
            'balance' => 0, 'tracking_enabled' => true,
        ]);
        $id = $exists ? $asset->id : (string) Str::uuid();
        $token = $caller->createToken('synthetic', [$ability], now()->addMinute());
        $this->withToken($token->plainTextToken)
            ->json($method, '/api/v1/assets/'.$id)
            ->assertForbidden()->assertJsonPath('data.2fa_pending', true);
        $this->assertDatabaseHas('assets', ['id' => $asset->id, 'user_id' => $owner->id]);
    }

    public function test_full_token_cannot_delete_foreign_asset_after_binding(): void
    {
        $owner = User::factory()->create();
        $caller = User::factory()->create();
        $asset = Asset::create([
            'user_id' => $owner->id, 'name' => 'Synthetic account', 'type' => 'CASH',
            'balance' => 0, 'tracking_enabled' => true,
        ]);
        $this->withToken($caller->createToken('synthetic', ['*'], now()->addMinute())->plainTextToken)
            ->deleteJson('/api/v1/assets/'.$asset->id)->assertForbidden();
        $this->assertDatabaseHas('assets', ['id' => $asset->id, 'user_id' => $owner->id]);
    }
}
