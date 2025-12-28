<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        then: function () {
            Route::prefix('api/v1/web')
                ->middleware('api')
                ->group(base_path('routes/api/v1/web.php'));

            Route::prefix('api/v1/mobile')
                ->middleware('api')
                ->group(base_path('routes/api/v1/mobile.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, \Illuminate\Http\Request $request) {
            if ($request->is('api/*') || $request->wantsJson()) {
                if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                    return new \App\Responses\ErrorResponse($e->getMessage(), 401);
                }

                $status = $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface 
                    ? $e->getStatusCode() 
                    : 500;
                
                // Keep 500 for internal errors, potentially 400 for logic
                if ($status === 0) $status = 500;

                return new \App\Responses\ErrorResponse(
                    message: $e->getMessage(),
                    status: $status
                );
            }
        });
    })->create();
