<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Responses\ResultResponse;
use App\Services\Transactions\LegacyCashFlowPreview;
use Illuminate\Http\Request;

final class LegacyCashFlowPreviewController extends Controller
{
    public function __invoke(Request $request, LegacyCashFlowPreview $service): ResultResponse
    {
        $data = $request->validate([
            'start' => ['required', 'date_format:Y-m-d'],
            'end' => ['required', 'date_format:Y-m-d'],
        ]);
        return new ResultResponse($service->preview($request->user(), $data['start'], $data['end']));
    }
}
