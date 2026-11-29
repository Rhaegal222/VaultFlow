<?php

use App\Http\Controllers\Api\V1\SmartCaptureController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| AI Routes
|--------------------------------------------------------------------------
|
| SmartCapture and other AI-powered endpoints.
|
*/

Route::middleware(['auth:sanctum', 'two-factor'])->group(function () {
    Route::post('smart-capture', [SmartCaptureController::class, 'process'])
        ->name('api.v1.smart-capture');
});
