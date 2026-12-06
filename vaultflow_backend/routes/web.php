<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json(['message' => 'VaultFow Backend API']);
});

// Framework ResetPassword notification uses this named, read-only browser entry.
// No session/cookie authentication or second password mutation endpoint.
Route::get('/reset-password', \App\Http\Controllers\PasswordRecoveryPage::class)
    ->withoutMiddleware('web')->name('password.reset');
