<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Responses\ResultResponse;
use App\Services\ReferenceData\ReferenceDataService;
use Illuminate\Http\Request;

/**
 * Serves public reference data (tax brackets, bank CSV import profiles).
 * Contains no user data and requires no authentication — the frontend uses
 * it to enrich its own bundled defaults, keeping the app fully usable offline.
 *
 * @OA\Tag(
 *     name="Reference Data",
 *     description="Public, unauthenticated reference data endpoints"
 * )
 */
class ReferenceDataController extends Controller
{
    public function __construct(
        protected ReferenceDataService $service
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/reference/tax-brackets",
     *     tags={"Reference Data"},
     *     summary="List tax brackets for a country/year",
     *     @OA\Parameter(name="country", in="query", @OA\Schema(type="string"), description="ISO country code, defaults to IT"),
     *     @OA\Parameter(name="year", in="query", @OA\Schema(type="integer"), description="Defaults to the latest year available"),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function taxBrackets(Request $request)
    {
        $brackets = $this->service->taxBrackets(
            $request->query('country'),
            $request->query('year') !== null ? (int) $request->query('year') : null
        );

        return new ResultResponse($brackets);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/reference/bank-profiles",
     *     tags={"Reference Data"},
     *     summary="List bank CSV import profiles",
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function bankProfiles()
    {
        return new ResultResponse($this->service->bankProfiles());
    }
}
