<?php

use App\Http\Controllers\Api\V1\DocumentController;
use Illuminate\Support\Facades\Route;

Route::prefix('documents')->middleware([\App\Http\Middleware\PrivateDocumentResponse::class, 'auth:sanctum', 'two-factor', 'throttle:60,1,documents-general:'])->group(function () {
    Route::get('/', [DocumentController::class, 'index']);
    Route::post('/', [DocumentController::class, 'store'])->middleware('throttle:10,1,documents-upload:');
    Route::get('/{id}', [DocumentController::class, 'show'])->whereUuid('id');
    Route::post('/{id}/process', [DocumentController::class, 'process'])->whereUuid('id')->middleware('throttle:3,1,documents-processing:');
    Route::post('/{id}/reprocess', [DocumentController::class, 'process'])->whereUuid('id')->middleware('throttle:3,1,documents-processing:');
    Route::get('/{id}/extractions/{revision}', [DocumentController::class, 'extraction'])->whereUuid('id')->where('revision', '[1-9][0-9]{0,8}');
    Route::post('/{id}/classification', [DocumentController::class, 'classify'])->whereUuid('id');
    Route::get('/{id}/history', [DocumentController::class, 'history'])->whereUuid('id');
    Route::get('/{id}/extractions/{revision}/review', [DocumentController::class, 'reviewDetail'])->whereUuid('id')->where('revision', '[1-9][0-9]{0,8}');
    Route::post('/{id}/import-statement', [\App\Http\Controllers\Api\V1\StatementImportController::class, 'store'])->whereUuid('id')->middleware('throttle:10,1,statement-import:');
    Route::get('/statement-coverage/{assetId}', [\App\Http\Controllers\Api\V1\StatementImportController::class, 'coverage'])->whereUuid('assetId');
    Route::post('/{id}/import-payslip', [DocumentController::class, 'importPayslip'])->whereUuid('id');
    Route::post('/{id}/review', [DocumentController::class, 'review'])->whereUuid('id');
    Route::delete('/{id}', [DocumentController::class, 'destroy'])->whereUuid('id');
});
