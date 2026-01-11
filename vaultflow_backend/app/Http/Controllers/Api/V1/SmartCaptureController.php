<?php

namespace App\Http\Controllers\Api\V1;

use App\Data\AI\SmartCaptureInputData;
use App\Http\Controllers\Controller;
use App\Http\Requests\AI\SmartCaptureRequest;
use App\Responses\ResultResponse;
use App\Services\AI\SmartCaptureService;

/**
 * SmartCapture Controller - AI-powered natural language transaction capture.
 */
class SmartCaptureController extends Controller
{
    public function __construct(
        protected SmartCaptureService $service
    ) {}

    /**
     * @OA\Post(
     *     path="/api/v1/smart-capture",
     *     tags={"SmartCapture"},
     *     summary="Process natural language transaction input",
     *     security={{"sanctum": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"text"},
     *             @OA\Property(property="text", type="string", example="Ho pagato 45€ di benzina con la Visa")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Transaction processed successfully"),
     *     @OA\Response(response=422, description="Processing failed")
     * )
     */
    public function process(SmartCaptureRequest $request)
    {
        $input = SmartCaptureInputData::from($request->validated());

        $result = $this->service->process($request->user(), $input);

        if ($result['success']) {
            return new ResultResponse([
                'transaction' => $result['transaction'],
                'extracted' => $result['extracted'],
                'confidence' => $result['confidence'],
            ], 'Transazione elaborata con successo');
        }

        return new ResultResponse(
            ['error' => $result['error']],
            'Elaborazione non riuscita',
            422
        );
    }
}
