<?php

use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::prefix('auth')->group(function () {
    // Public login
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);

    // Authenticated Auth Routes
    Route::middleware('auth:sanctum')->group(function () {
        // 2FA Verification & Token Management
        Route::post('/2fa/verify', [AuthController::class, 'verifyTwoFactor']);
        Route::post('/2fa/resend', [AuthController::class, 'resendTwoFactor']);
        Route::post('/refresh', [AuthController::class, 'refresh']);

        // Full Access (Auth + 2FA)
        Route::middleware('two-factor')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [AuthController::class, 'me']);
        });
    });
});
