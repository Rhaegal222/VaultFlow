<?php

use App\Http\Controllers\Api\V1\TransactionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'two-factor'])->group(function () {
    // Registered before apiResource() so "import" isn't captured by transactions/{transaction}.
    Route::post('transactions/import', [TransactionController::class, 'import'])
        ->middleware(\App\Http\Middleware\PrivateDocumentResponse::class);
    Route::apiResource('transactions', TransactionController::class);
});
