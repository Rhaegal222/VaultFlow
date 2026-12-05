<?php

use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::prefix('auth')->middleware(\App\Http\Middleware\PrivateDocumentResponse::class)->group(function () {
    // Public login
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
        ->middleware(\App\Http\Middleware\AdmitPasswordRecovery::class.':forgot');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware(\App\Http\Middleware\AdmitPasswordRecovery::class.':reset');

    // Authenticated Auth Routes
    Route::middleware('auth:sanctum')->group(function () {
        // 2FA Verification & Token Management
        Route::post('/2fa/verify', [AuthController::class, 'verifyTwoFactor'])->middleware('throttle:5,1');
        Route::post('/2fa/resend', [AuthController::class, 'resendTwoFactor'])->middleware('throttle:3,1');
        Route::post('/refresh', [AuthController::class, 'refresh']);

        // Full Access (Auth + 2FA)
        Route::middleware('two-factor')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [AuthController::class, 'me']);
        });
    });
});
