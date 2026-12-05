<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Data\AI\SmartCaptureInputData;
use App\Http\Controllers\Controller;
use App\Http\Middleware\PrivateDocumentResponse;
use App\Http\Requests\AI\SmartCaptureRequest;
use App\Responses\ErrorResponse;
use App\Services\AI\SmartCaptureService;
use Symfony\Component\HttpFoundation\Response;

class SmartCaptureController extends Controller
{
    public function __construct(protected SmartCaptureService $service) {}

    /** Consent and validation remain required; no automatic accounting write. */
    public function process(SmartCaptureRequest $request): Response
    {
        $result = $this->service->process($request->user(), SmartCaptureInputData::from($request->validated()));

        // No success branch until a reviewed draft contract exists.
        return PrivateDocumentResponse::protect(new ErrorResponse(
            'Acquisizione non disponibile in attesa della revisione del contratto.',
            503,
            ['code' => SmartCaptureService::HOLD_CODE],
        ));
    }
}
