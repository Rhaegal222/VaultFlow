<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Load API V1 Routes
Route::prefix('v1')->group(function () {
    require __DIR__ . '/api/v1/auth.php';
    require __DIR__ . '/api/v1/system.php';
    require __DIR__ . '/api/v1/expenses.php'; // Legacy/Specific
    require __DIR__ . '/api/v1/assets.php';
    require __DIR__ . '/api/v1/transactions.php'; // Unified generic
    require __DIR__ . '/api/v1/ai.php'; // SmartCapture AI
    require __DIR__ . '/api/v1/reference.php'; // Reference data & financial insights
    require __DIR__ . '/api/v1/documents.php';
    require __DIR__ . '/api/v1/payslips.php'; // Payslip tracker & anomaly detection
    require __DIR__ . '/api/v1/goals.php'; // Financial goals & scenario comparison
    require __DIR__ . '/api/v1/exports.php'; // Professional-facing document exports (PDF dossiers)
});
