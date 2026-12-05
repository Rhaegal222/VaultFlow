<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Auth\CurrentDeviceSession;
use App\Http\Middleware\EnsureCurrentDeviceSession;
use App\Models\User;
use App\Services\Auth\DeviceSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\TransientToken;
use Tests\TestCase;

final class CurrentDeviceSessionTest extends TestCase
{
    use RefreshDatabase;

    private function strictRoutes(): void
    {
        foreach (['access', 'refresh', 'invalid'] as $role) {
            Route::get('/api/p5-test/session/'.$role, function (Request $request) {
                $context = $request->attributes->get(CurrentDeviceSession::class);

                return response()->json(['session' => $context->sessionId, 'generation' => $context->generation, 'role' => $context->role]);
            })->middleware(['api', 'auth:sanctum', 'device-session:'.$role]);
        }
    }

    private function callStrict(string $role, string $bearer): \Illuminate\Testing\TestResponse
    {
        app('auth')->forgetGuards();

        return $this->withToken($bearer)->getJson('/api/p5-test/session/'.$role);
    }

    public function test_strict_http_gate_accepts_only_current_matching_bearer_role(): void
    {
        $this->strictRoutes();
        $user = User::factory()->create();
        $service = new DeviceSessionService;
        $first = $service->issue($user, 'Synthetic device');
        $this->callStrict('access', $first['access_token'])->assertOk()
            ->assertJsonPath('session', $first['session_id'])->assertJsonPath('generation', 1)
            ->assertJsonPath('role', 'access')->assertHeader('Pragma', 'no-cache');
        $this->callStrict('refresh', $first['refresh_token'])->assertOk()->assertJsonPath('role', 'refresh');
        $this->callStrict('access', $first['refresh_token'])->assertUnauthorized()->assertJsonPath('errors.code', 'AUTH_DENIED');
        $this->callStrict('refresh', $first['access_token'])->assertUnauthorized();
        $this->callStrict('invalid', $first['access_token'])->assertUnauthorized();
        $legacy = $user->createToken('synthetic legacy', ['*'], now()->addHour())->plainTextToken;
        $this->callStrict('access', $legacy)->assertUnauthorized();
        $pending = $user->createToken('synthetic pending', ['issue:2fa'], now()->addMinute())->plainTextToken;
        $this->callStrict('access', $pending)->assertUnauthorized();
        $next = $service->rotate($user->withAccessToken(PersonalAccessToken::findToken($first['refresh_token'])));
        $this->callStrict('access', $first['access_token'])->assertUnauthorized();
        $this->callStrict('refresh', $first['refresh_token'])->assertUnauthorized();
        $this->callStrict('access', $next['access_token'])->assertOk()->assertJsonPath('generation', 2);
        $service->revokeCurrentFamily($user->withAccessToken(PersonalAccessToken::findToken($next['access_token'])));
        $this->callStrict('access', $next['access_token'])->assertUnauthorized();
        $this->callStrict('refresh', $next['refresh_token'])->assertUnauthorized();
    }

    public function test_stale_guard_identity_and_transient_or_foreign_context_are_denied(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $service = new DeviceSessionService;
        $first = $service->issue($owner, 'Synthetic device');
        $access = PersonalAccessToken::findToken($first['access_token']);
        $refresh = PersonalAccessToken::findToken($first['refresh_token']);
        $middleware = app(EnsureCurrentDeviceSession::class);
        $next = static fn () => response()->json(['unexpected' => true]);
        $request = Request::create('/api/p5-test/session/access', 'GET');
        $request->headers->set('Authorization', 'Bearer '.$first['access_token']);
        $request->setUserResolver(fn () => $other->withAccessToken($access));
        self::assertSame(401, $middleware->handle($request, $next)->getStatusCode());
        $request->setUserResolver(fn () => $owner->withAccessToken(new TransientToken));
        self::assertSame(401, $middleware->handle($request, $next)->getStatusCode());
        $request->setUserResolver(fn () => $owner->withAccessToken($access));
        $request->headers->set('Authorization', 'Bearer '.$access->id.'|synthetic-wrong-secret');
        self::assertSame(401, $middleware->handle($request, $next)->getStatusCode());
        $request->headers->set('Authorization', 'Bearer '.$first['access_token']);
        $service->rotate($owner->withAccessToken($refresh));
        self::assertSame(401, $middleware->handle($request, $next)->getStatusCode());
        self::assertNull($request->attributes->get(CurrentDeviceSession::class));
    }

    public function test_expired_or_overextended_credential_cannot_pass_strict_gate(): void
    {
        $this->strictRoutes();
        $user = User::factory()->create();
        $first = (new DeviceSessionService)->issue($user, 'Synthetic device');
        $access = PersonalAccessToken::findToken($first['access_token']);
        DB::table('personal_access_tokens')->where('id', $access->id)->update(['expires_at' => now()->addDays(30)]);
        $this->callStrict('access', $first['access_token'])->assertUnauthorized();
        $this->travel(15)->days();
        $this->callStrict('access', $first['access_token'])->assertUnauthorized();
        $this->callStrict('refresh', $first['refresh_token'])->assertUnauthorized();
    }

    public function test_strict_gate_precedes_model_binding_and_is_not_implicitly_activated(): void
    {
        $this->strictRoutes();
        foreach (Route::getRoutes() as $route) {
            if ($route->uri() === 'api/p5-test/session/access') {
                $resolved = app('router')->gatherRouteMiddleware($route);
                $gate = array_search(EnsureCurrentDeviceSession::class.':access', $resolved, true);
                $binding = array_search(SubstituteBindings::class, $resolved, true);
                self::assertIsInt($gate);
                self::assertIsInt($binding);
                self::assertLessThan($binding, $gate);
            }
            if (str_starts_with($route->uri(), 'api/v1/')) {
                self::assertFalse(collect($route->gatherMiddleware())->contains(fn ($item) => is_string($item) && str_starts_with($item, 'device-session')));
            }
        }
    }
}
