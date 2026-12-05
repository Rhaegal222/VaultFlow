<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Responses\ResultResponse;
use App\Services\Reconciliation\TransferDecisionEvidence;
use Illuminate\Http\Request;

final class TransferDecisionEvidenceController extends Controller
{
    public function __invoke(Request $request, string $id, TransferDecisionEvidence $service): ResultResponse
    {
        return new ResultResponse($service->forDecision($request->user(), $id));
    }
}
