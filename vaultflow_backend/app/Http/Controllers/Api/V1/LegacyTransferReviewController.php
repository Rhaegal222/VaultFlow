<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Responses\ResultResponse;
use App\Services\Transactions\LegacyTransferReview;
use Illuminate\Http\Request;

final class LegacyTransferReviewController extends Controller
{
    public function show(Request $request, string $id, LegacyTransferReview $service): ResultResponse
    {
        return new ResultResponse($service->inspect($request->user(), $id));
    }

    public function store(Request $request, string $id, LegacyTransferReview $service): ResultResponse
    {
        $data = $request->validate(['operation_id' => ['required', 'uuid'], 'reason' => ['required', 'string', 'max:1000']]);
        $result = $service->request($request->user(), $id, $data['operation_id'], $data['reason']);
        return new ResultResponse($result, 'Legacy transfer review requested', $result['replayed'] ? 200 : 201);
    }
}
