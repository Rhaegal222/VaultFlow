<?php

use App\Http\Controllers\Api\V1\CarExpenseController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Expense Tracking Routes
|--------------------------------------------------------------------------
*/

Route::prefix('expenses')->middleware(['auth:sanctum', 'two-factor'])->group(function () {
    Route::post('/car-expenses', [CarExpenseController::class, 'store']);
});
