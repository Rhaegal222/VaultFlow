<?php

use App\Http\Controllers\Api\V1\PayslipController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Payslip Tracker Routes
|--------------------------------------------------------------------------
|
| Upload payslips (as a PDF file or already-extracted text), list payslip
| history, and read back detected anomalies / manage anomaly-detection
| settings.
*/

Route::prefix('payslips')->middleware([\App\Http\Middleware\PrivateDocumentResponse::class, 'auth:sanctum', 'two-factor'])->group(function () {
    Route::get('/', [PayslipController::class, 'index'])->name('api.v1.payslips.index');
    Route::post('/', [PayslipController::class, 'store'])->middleware('throttle:10,1,documents-upload:')->name('api.v1.payslips.store');
    Route::get('/anomalies', [PayslipController::class, 'anomalies'])->name('api.v1.payslips.anomalies');
    Route::get('/settings', [PayslipController::class, 'showSettings'])->name('api.v1.payslips.settings.show');
    Route::put('/settings', [PayslipController::class, 'updateSettings'])->name('api.v1.payslips.settings.update');
});
