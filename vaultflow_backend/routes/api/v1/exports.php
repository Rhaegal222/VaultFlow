<?php

use App\Http\Controllers\Api\V1\ExportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'two-factor'])->prefix('exports')->group(function () {
    Route::get('dossier', [ExportController::class, 'dossier']);
});
