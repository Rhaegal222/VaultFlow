<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Data\Payslips\PayslipSubmissionReceipt;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payslips\StorePayslipRequest;
use App\Http\Requests\Payslips\UpdatePayslipSettingsRequest;
use App\Responses\ErrorResponse;
use App\Responses\ResultResponse;
use Illuminate\Database\QueryException;
use App\Services\Payslips\PayslipService;
use Illuminate\Http\Request;

/**
 * Payslip Tracker Controller.
 *
 * Turns the one-off manual "upload payslip PDFs, extract gross/net/hours,
 * flag anomalies" forensic pass into a recurring feature: upload a payslip
 * (as a PDF file or already-extracted text), list payslip history, and read
 * back detected anomalies (flat net, deviation from average, target-net
 * shortfall).
 *
 * Lean by design (STD-008 §4.3): validates via Form Requests, delegates
 * every operation to PayslipService, and returns a response. It never
 * touches PayslipRepository or Eloquent directly.
 */
class PayslipController extends Controller
{
    public function __construct(
        protected PayslipService $service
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
        $payslips = $this->service->index($request->user());

        return new ResultResponse($payslips, 'Buste paga recuperate con successo');
    }

    /**
     * @OA\Post(
     *     path="/api/v1/payslips",
     *     tags={"Payslips"},
     *     summary="Submit a payslip for local document review",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=202, description="Document accepted for review"),
     *     @OA\Response(response=422, description="Extraction failed")
     * )
     */
    public function store(StorePayslipRequest $request)
    {
        try {
            $document = $this->service->submit($request->user(), $request->file('file'), $request->validated('text'));
        } catch (QueryException $error) {
            // Infrastructure failures must not be presented as invalid documents.
            throw $error;
        } catch (\RuntimeException) {
            return new ErrorResponse('Elaborazione documentale non riuscita', 422,
                ['code' => 'PAYSLIP_INTAKE_FAILED']);
        }

        $receipt = PayslipSubmissionReceipt::fromDocument($request->user(), $document);

        return new ResultResponse($receipt->toArray(), 'Documento acquisito per revisione', 202);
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
        $anomalies = $this->service->anomalies($request->user());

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
        $settings = $this->service->showSettings($request->user());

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
        $settings = $this->service->updateSettings($request->user(), $request->toDto());

        return new ResultResponse($settings, 'Impostazioni aggiornate con successo');
    }
}
