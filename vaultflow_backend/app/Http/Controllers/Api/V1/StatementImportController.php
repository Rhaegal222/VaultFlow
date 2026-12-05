<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Data\Reconciliation\DateRange;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reconciliation\StatementCoverageRequest;
use App\Http\Requests\Reconciliation\StoreStatementImportRequest;
use App\Responses\ResultResponse;
use App\Services\Reconciliation\CurrentStatementCoverage;
use App\Services\Reconciliation\StatementImportApplication;

final class StatementImportController extends Controller
{
    public function store(StoreStatementImportRequest $request, string $id, StatementImportApplication $service): ResultResponse
    {
        $input = $request->validated();

        return new ResultResponse($service->import($request->user(), $id, (int) $input['revision'], $input['asset_id']));
    }

    public function coverage(StatementCoverageRequest $request, string $assetId, CurrentStatementCoverage $service): ResultResponse
    {
        $input = $request->validated();

        return new ResultResponse($service->forAccount($request->user(), $assetId, new DateRange($input['start'], $input['end'])));
    }
}
