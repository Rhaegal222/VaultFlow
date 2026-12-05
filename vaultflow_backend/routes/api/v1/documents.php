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
    Route::prefix('reconciliation')->group(function () {
        Route::get('/imports', [\App\Http\Controllers\Api\V1\ReconciliationController::class, 'imports']);
        Route::get('/imports/{id}/rows', [\App\Http\Controllers\Api\V1\ReconciliationController::class, 'rows'])->whereUuid('id');
        Route::post('/imports/{id}/review-overlap', [\App\Http\Controllers\Api\V1\ReconciliationController::class, 'reviewOverlap'])->whereUuid('id')->middleware('throttle:10,1,p2-overlap:');
        Route::post('/imports/{id}/review-revision', [\App\Http\Controllers\Api\V1\StatementRevisionReviewController::class, 'store'])->whereUuid('id')->middleware('throttle:10,1,p2-revision-review:');
        Route::get('/imports/{id}/review-revision', [\App\Http\Controllers\Api\V1\StatementRevisionReviewController::class, 'show'])->whereUuid('id');
        Route::post('/runs', [\App\Http\Controllers\Api\V1\ReconciliationController::class, 'submit'])->middleware('throttle:10,1,p2-run:');
        Route::get('/runs/{id}', [\App\Http\Controllers\Api\V1\ReconciliationController::class, 'runStatus'])->whereUuid('id');
        Route::get('/transfer-window', [\App\Http\Controllers\Api\V1\ReconciliationController::class, 'transferWindow']);
        Route::post('/transfer-window', [\App\Http\Controllers\Api\V1\ReconciliationController::class, 'configureTransferWindow'])->middleware('throttle:10,1,p2-transfer-policy:');
        Route::post('/transfers/confirm-exact', [\App\Http\Controllers\Api\V1\ReconciliationController::class, 'confirmTransfer'])->middleware('throttle:10,1,p2-transfer:');
        Route::post('/transfers/confirm-residual', [\App\Http\Controllers\Api\V1\ReconciliationController::class, 'confirmResidual'])->middleware('throttle:10,1,p2-transfer:');
        Route::post('/transfers/confirm-reviewed-exact', [\App\Http\Controllers\Api\V1\ReconciliationController::class, 'confirmReviewedExact'])->middleware('throttle:10,1,p2-transfer:');
        Route::post('/transfers/reject-candidate', [\App\Http\Controllers\Api\V1\ReconciliationController::class, 'rejectCandidate'])->middleware('throttle:10,1,p2-transfer:');
        Route::post('/transfers/{id}/reopen-candidate', [\App\Http\Controllers\Api\V1\ReconciliationController::class, 'reopenCandidate'])->whereUuid('id')->middleware('throttle:10,1,p2-transfer:');
        Route::get('/transfers/{id}/timeline', \App\Http\Controllers\Api\V1\TransferDecisionTimelineController::class)->whereUuid('id');
        Route::get('/transfers/{id}/evidence', \App\Http\Controllers\Api\V1\TransferDecisionEvidenceController::class)->whereUuid('id');
        Route::get('/transfers/{id}', [\App\Http\Controllers\Api\V1\ReconciliationController::class, 'transferState'])->whereUuid('id');
        Route::post('/transfers/{id}/reverse', [\App\Http\Controllers\Api\V1\ReconciliationController::class, 'reverseTransfer'])->whereUuid('id')->middleware('throttle:10,1,p2-transfer:');
        Route::post('/coverage', [\App\Http\Controllers\Api\V1\ReconciliationController::class, 'completeness']);
        Route::post('/salary/employments', [\App\Http\Controllers\Api\V1\SalaryReconciliationController::class, 'declareEmployment'])->middleware('throttle:10,1,p2-salary:');
        Route::post('/salary/obligations', [\App\Http\Controllers\Api\V1\SalaryReconciliationController::class, 'recordObligation'])->middleware('throttle:10,1,p2-salary:');
        Route::post('/salary/{id}/link-payroll', [\App\Http\Controllers\Api\V1\SalaryReconciliationController::class, 'linkPayroll'])->whereUuid('id')->middleware('throttle:10,1,p2-salary:');
        Route::post('/salary/{id}/allocate', [\App\Http\Controllers\Api\V1\SalaryReconciliationController::class, 'allocate'])->whereUuid('id')->middleware('throttle:10,1,p2-salary:');
        Route::post('/salary/allocations/{id}/reverse', [\App\Http\Controllers\Api\V1\SalaryReconciliationController::class, 'reverse'])->whereUuid('id')->middleware('throttle:10,1,p2-salary:');
        Route::post('/observations', [\App\Http\Controllers\Api\V1\ObservationReconciliationController::class, 'record'])->middleware('throttle:10,1,p2-observation-write:');
        Route::post('/observation-policies', [\App\Http\Controllers\Api\V1\ObservationReconciliationController::class, 'policy'])->middleware('throttle:10,1,p2-observation-write:');
        Route::post('/observations/select', [\App\Http\Controllers\Api\V1\ObservationReconciliationController::class, 'select']);
        Route::post('/observations/pin', [\App\Http\Controllers\Api\V1\ObservationReconciliationController::class, 'pin'])->middleware('throttle:10,1,p2-observation-write:');
        Route::get('/observations/review-evidence/{kind}/{id}', [\App\Http\Controllers\Api\V1\ObservationReconciliationController::class, 'reviewEvidence'])->whereIn('kind', ['pin', 'discrepancy'])->whereUuid('id');
        Route::post('/observations/acknowledge', [\App\Http\Controllers\Api\V1\ObservationReconciliationController::class, 'acknowledge'])->middleware('throttle:10,1,p2-observation-write:');
        Route::post('/fx', [\App\Http\Controllers\Api\V1\ObservationReconciliationController::class, 'recordFx'])->middleware('throttle:10,1,p2-observation-write:');
        Route::post('/valuation-receipts', [\App\Http\Controllers\Api\V1\ObservationReconciliationController::class, 'captureValuation'])->middleware('throttle:10,1,p2-valuation-receipt:');
        Route::post('/valuation-receipts/reviewed-cash', [\App\Http\Controllers\Api\V1\ObservationReconciliationController::class, 'captureReviewedValuation'])->middleware('throttle:10,1,p2-valuation-receipt:');
        Route::get('/valuation-receipts/{id}', [\App\Http\Controllers\Api\V1\ObservationReconciliationController::class, 'valuationReceipt'])->whereUuid('id');
        Route::post('/valuation-preview', [\App\Http\Controllers\Api\V1\ObservationReconciliationController::class, 'preview'])->middleware('throttle:10,1,p2-preview:');
        Route::get('/salary/{id}', [\App\Http\Controllers\Api\V1\ReconciliationController::class, 'salary'])->whereUuid('id');
    });
    Route::post('/{id}/import-statement', [\App\Http\Controllers\Api\V1\StatementImportController::class, 'store'])->whereUuid('id')->middleware('throttle:10,1,statement-import:');
    Route::get('/statement-coverage/{assetId}', [\App\Http\Controllers\Api\V1\StatementImportController::class, 'coverage'])->whereUuid('assetId');
    Route::post('/{id}/import-payslip', [DocumentController::class, 'importPayslip'])->whereUuid('id');
    Route::post('/{id}/review', [DocumentController::class, 'review'])->whereUuid('id');
    Route::delete('/{id}', [DocumentController::class, 'destroy'])->whereUuid('id');
});
