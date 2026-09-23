<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payslips\StorePayslipRequest;
use App\Http\Requests\Payslips\UpdatePayslipSettingsRequest;
use App\Repositories\PayslipRepository;
use App\Responses\ResultResponse;
use App\Services\Payslips\PayslipAnomalyService;
use App\Services\Payslips\PayslipExtractionService;
use Illuminate\Http\Request;

/**
 * Payslip Tracker Controller.
 *
 * Turns the one-off manual "upload payslip PDFs, extract gross/net/hours,
 * flag anomalies" forensic pass into a recurring feature: upload a
 * payslip's extracted text, list payslip history, and read back detected
 * anomalies (flat net, deviation from average, target-net shortfall).
 */
class PayslipController extends Controller
{
    public function __construct(
        protected PayslipExtractionService $extractionService,
        protected PayslipAnomalyService $anomalyService,
        protected PayslipRepository $repository
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/payslips",
     *     tags={"Payslips"},
     *     summary="List the authenticated user's payslip history",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="List of payslips")
     * )
     */
    public function index(Request $request)
    {
        $payslips = $this->repository->getAllForUser($request->user());

        return new ResultResponse($payslips, 'Buste paga recuperate con successo');
    }

    /**
     * @OA\Post(
     *     path="/api/v1/payslips",
     *     tags={"Payslips"},
     *     summary="Upload a payslip (as already-extracted PDF text) and extract structured data via AI",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=201, description="Payslip extracted and stored"),
     *     @OA\Response(response=422, description="Extraction failed")
     * )
     */
    public function store(StorePayslipRequest $request)
    {
        $data = $request->validated();

        try {
            $payslip = $this->extractionService->extractAndStore(
                $request->user(),
                $data['text'],
                $data['source_file_name'] ?? null
            );
        } catch (\RuntimeException $e) {
            return new ResultResponse(['error' => $e->getMessage()], 'Estrazione non riuscita', 422);
        }

        return new ResultResponse($payslip, 'Busta paga elaborata con successo', 201);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/payslips/anomalies",
     *     tags={"Payslips"},
     *     summary="Detect anomalies across the authenticated user's payslip history",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="List of detected anomalies")
     * )
     */
    public function anomalies(Request $request)
    {
        $anomalies = $this->anomalyService->detect($request->user());

        return new ResultResponse($anomalies, 'Anomalie calcolate con successo');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/payslips/settings",
     *     tags={"Payslips"},
     *     summary="Get the authenticated user's payslip anomaly-detection settings (target net, thresholds)",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Payslip settings")
     * )
     */
    public function showSettings(Request $request)
    {
        $settings = $this->repository->getSettingsForUser($request->user());

        return new ResultResponse($settings, 'Impostazioni recuperate con successo');
    }

    /**
     * @OA\Put(
     *     path="/api/v1/payslips/settings",
     *     tags={"Payslips"},
     *     summary="Set the target net salary and/or anomaly thresholds used by the detector",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Payslip settings updated")
     * )
     */
    public function updateSettings(UpdatePayslipSettingsRequest $request)
    {
        $settings = $this->repository->upsertSettingsForUser($request->user(), $request->validated());

        return new ResultResponse($settings, 'Impostazioni aggiornate con successo');
    }
}
