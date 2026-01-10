<?php

use App\Http\Controllers\Api\V1\VersionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| System Utilities & Versioning
|--------------------------------------------------------------------------
*/

Route::prefix('system')->group(function () {
    // Version Check (Public)
    Route::get('/version/check', [VersionController::class, 'check']);
    Route::post('/version/update', [VersionController::class, 'update']);

    // Debug DB (Public)
    Route::get('/debug-db', function () {
        return [
            'default' => config('database.default'),
            'connection' => config('database.connections.' . config('database.default')),
            'env_host' => env('DB_HOST'),
            'env_db' => env('DB_DATABASE'),
        ];
    });
});
