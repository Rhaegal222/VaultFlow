<?php

use App\Http\Controllers\Api\V1\AssetController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'two-factor'])->group(function () {
    // Registered before the apiResource's assets/{asset} route so "crypto"
    // isn't swallowed by the {asset} route-model-binding parameter.
    Route::get('assets/crypto/holdings', [AssetController::class, 'cryptoHoldings']);
    Route::get('assets/crypto/search', [AssetController::class, 'searchCryptoCoins']);
    Route::apiResource('assets', AssetController::class);
});
