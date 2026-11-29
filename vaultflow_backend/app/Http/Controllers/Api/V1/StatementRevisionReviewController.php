<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Responses\ResultResponse;
use App\Services\Reconciliation\StatementRevisionReview;
use Illuminate\Http\Request;

final class StatementRevisionReviewController extends Controller
{
    public function store(Request $request, string $id, StatementRevisionReview $service): ResultResponse
    {
        $input = $request->validate([
            'previous_import_id' => ['required', 'uuid'],
            'mapping' => ['present', 'array', 'max:10000'],
            'mapping.*' => ['nullable', 'uuid'],
            'retired' => ['present', 'array', 'max:10000'],
            'retired.*' => ['required', 'uuid', 'distinct'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $result = $service->record($request->user(), $id, $input['previous_import_id'], $input['mapping'], $input['retired'], $input['reason']);
        return new ResultResponse($result, 'Revision correspondence recorded', $result['replayed'] ? 200 : 201);
    }

    public function show(Request $request, string $id, StatementRevisionReview $service): ResultResponse
    {
        return new ResultResponse($service->status($request->user(), $id));
    }
}
