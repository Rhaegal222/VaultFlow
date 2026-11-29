<?php

use App\Http\Controllers\Api\V1\VersionController;
use Illuminate\Support\Facades\Route;

Route::prefix('system')->group(function () {
    Route::get('/version/check', [VersionController::class, 'check'])->middleware('throttle:60,1');
    // Releases are managed by trusted deployment tooling, not public clients.
});
