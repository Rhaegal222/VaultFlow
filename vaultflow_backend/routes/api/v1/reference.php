<?php

use App\Http\Controllers\Api\V1\FinancialInsightController;
use App\Http\Controllers\Api\V1\ReferenceDataController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Reference Data & Financial Insights
|--------------------------------------------------------------------------
|
| No auth, no user data, cheap to call. Used by the frontend to enrich its
| own bundled offline defaults (tax brackets, bank CSV import profiles) and
| to surface the LLM-summarized financial/tax news feed collected by the
| `insights:fetch` scheduled command.
*/

Route::prefix('reference')->group(function () {
    Route::get('/tax-brackets', [ReferenceDataController::class, 'taxBrackets']);
    Route::get('/bank-profiles', [ReferenceDataController::class, 'bankProfiles']);
});

Route::get('/insights', [FinancialInsightController::class, 'index']);
