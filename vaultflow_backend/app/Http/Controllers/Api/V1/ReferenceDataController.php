<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\TaxBracket;
use App\Responses\ResultResponse;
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
        $country = strtoupper($request->query('country', 'IT'));
        $year = $request->query('year');

        $query = TaxBracket::where('country', $country);

        if ($year) {
            $query->where('year', (int) $year);
        } else {
            $latestYear = (clone $query)->max('year');
            $query->where('year', $latestYear);
        }

        $brackets = $query->orderBy('bracket_order')->get();

        return new ResultResponse(
            $brackets->map(fn (TaxBracket $b) => [
                'minIncome' => $b->min_income,
                'maxIncome' => $b->max_income,
                'rate' => $b->rate,
                'baseTax' => $b->base_tax,
            ])
        );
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
        return new ResultResponse(config('bank_profiles'));
    }
}
