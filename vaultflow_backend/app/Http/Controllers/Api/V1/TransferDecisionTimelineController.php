<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Responses\ResultResponse;
use App\Services\Reconciliation\TransferDecisionTimeline;
use Illuminate\Http\Request;

final class TransferDecisionTimelineController extends Controller
{
    public function __invoke(Request $request, string $id, TransferDecisionTimeline $service): ResultResponse
    {
        $input = $request->validate(['as_of' => ['required', 'string', 'max:25']]);
        return new ResultResponse($service->at($request->user(), $id, $input['as_of']));
    }
}
