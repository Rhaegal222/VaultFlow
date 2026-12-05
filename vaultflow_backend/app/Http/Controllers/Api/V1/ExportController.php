<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Export\ExportDossierService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Generates professional-facing export documents (PDF dossiers) from the
 * user's own data, e.g. to hand to an accountant or consultant.
 *
 * @OA\Tag(
 *     name="Exports",
 *     description="Downloadable professional-facing document exports"
 * )
 */
class ExportController extends Controller
{
    public function __construct(
        protected ExportDossierService $exportDossierService
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/exports/dossier",
     *     tags={"Exports"},
     *     summary="Download the net worth & transaction summary as a PDF",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="months",
     *         in="query",
     *         description="How many months of transaction history to include (default 6)",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(response=200, description="PDF file download")
     * )
     */
    public function dossier(Request $request): Response
    {
        $months = (int) $request->query('months', 6);
        $months = $months > 0 ? min($months, 60) : 6;

        $pdf = $this->exportDossierService->netWorthSummaryPdf($request->user(), $months);

        $filename = sprintf('vaultflow-riepilogo-%s.pdf', now()->format('Y-m-d'));

        $response = $pdf->download($filename);
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    }
}
