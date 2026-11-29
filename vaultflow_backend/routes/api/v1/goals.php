<?php

use App\Http\Controllers\Api\V1\FinancialGoalController;
use App\Http\Controllers\Api\V1\GoalScenarioController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'two-factor'])->group(function () {
    // Specific routes must be registered before the apiResource below so
    // "suggested-starting-balance" isn't swallowed by the {goal} wildcard.
    Route::get('goals/suggested-starting-balance', [FinancialGoalController::class, 'suggestedStartingBalance']);
    Route::get('goals/{goal}/projection', [FinancialGoalController::class, 'projection']);

    Route::apiResource('goals', FinancialGoalController::class);

    Route::post('goals/{goal}/scenarios', [GoalScenarioController::class, 'store']);
    Route::put('goals/{goal}/scenarios/{scenario}', [GoalScenarioController::class, 'update']);
    Route::delete('goals/{goal}/scenarios/{scenario}', [GoalScenarioController::class, 'destroy']);
});
