<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

// Composer's generated platform check may be bypassed or PHP-only.
// Fail closed for every Laravel HTTP/CLI/worker bootstrap, including cached config.
if (PHP_VERSION_ID < 80427 || PHP_VERSION_ID >= 80500 || PHP_INT_SIZE !== 8 || ! extension_loaded('bcmath')) {
    throw new \RuntimeException('Unsupported application platform.');
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(__DIR__ . '/../routes/channels.php', [
        'middleware' => ['api', 'auth:sanctum', 'two-factor', 'throttle:60,1'],
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'two-factor' => \App\Http\Middleware\EnsureTwoFactorVerified::class,
            'device-session' => \App\Http\Middleware\EnsureCurrentDeviceSession::class,
        ]);
        // The opt-in strict family gate also runs before resource resolution.
        $middleware->prependToPriorityList(
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\EnsureCurrentDeviceSession::class,
        );
        // Authentication and full-access gate must precede implicit model resolution.
        $middleware->prependToPriorityList(
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\EnsureTwoFactorVerified::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response) {
            if (request()->is('api/v1/auth/*', 'api/v1/documents', 'api/v1/documents/*', 'api/v1/payslips', 'api/v1/payslips/*', 'api/v1/transactions', 'api/v1/transactions/*', 'api/v1/exports/dossier', 'api/v1/goals/*/projection')) {
                return \App\Http\Middleware\PrivateDocumentResponse::protect($response);
            }
            return $response;
        });
        $exceptions->render(function (Throwable $e, \Illuminate\Http\Request $request) {
            if ($request->is('api/*') || $request->wantsJson()) {
                if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                    if ($request->is('api/v1/auth/*')) {
                        return \App\Responses\AuthFailureResponse::fromThrowable($e);
                    }
                    return new \App\Responses\ErrorResponse($e->getMessage(), 401);
                }

                if ($e instanceof \Illuminate\Validation\ValidationException) {
                    return new \App\Responses\ErrorResponse($e->getMessage(), $e->status, $e->errors());
                }

                $status = $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface
                    ? $e->getStatusCode()
                    : 500;

                // Keep 500 for internal errors, potentially 400 for logic
                if ($status === 0) $status = 500;

                return new \App\Responses\ErrorResponse(
                    message: $status >= 500 ? 'Internal server error' : $e->getMessage(),
                    status: $status
                );
            }
        });
    })->create();
