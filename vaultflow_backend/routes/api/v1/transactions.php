<?php

use App\Http\Controllers\Api\V1\TransactionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'two-factor'])->group(function () {
    // Registered before apiResource() so "import" isn't captured by transactions/{transaction}.
    Route::post('transactions/import', [TransactionController::class, 'import'])
        ->middleware(\App\Http\Middleware\PrivateDocumentResponse::class);
    Route::get('transactions/{id}/legacy-transfer-review', [\App\Http\Controllers\Api\V1\LegacyTransferReviewController::class, 'show'])
        ->whereUuid('id')->middleware([\App\Http\Middleware\PrivateDocumentResponse::class, 'throttle:60,1,p2-legacy-review-read:']);
    Route::post('transactions/{id}/legacy-transfer-review', [\App\Http\Controllers\Api\V1\LegacyTransferReviewController::class, 'store'])
        ->whereUuid('id')->middleware([\App\Http\Middleware\PrivateDocumentResponse::class, 'throttle:10,1,p2-legacy-review-write:']);
    Route::post('transactions/{id}/legacy-transfer-quarantine', [\App\Http\Controllers\Api\V1\LegacyTransferReviewController::class, 'quarantine'])
        ->whereUuid('id')->middleware([\App\Http\Middleware\PrivateDocumentResponse::class, 'throttle:10,1,p2-legacy-review-write:']);
    Route::post('transactions/legacy-cash-flow-preview', \App\Http\Controllers\Api\V1\LegacyCashFlowPreviewController::class)
        ->middleware([\App\Http\Middleware\PrivateDocumentResponse::class, 'throttle:10,1,p2-legacy-preview:']);
    Route::apiResource('transactions', TransactionController::class)->middleware(\App\Http\Middleware\PrivateDocumentResponse::class);
});
