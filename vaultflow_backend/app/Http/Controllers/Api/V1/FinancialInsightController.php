<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Responses\ResultResponse;
use App\Services\Insight\InsightService;
use Illuminate\Http\Request;

/**
 * Read-only feed of collected financial/tax insights. Public, no user data.
 *
 * @OA\Tag(
 *     name="Financial Insights",
 *     description="Public, LLM-summarized financial/tax news feed"
 * )
 */
class FinancialInsightController extends Controller
{
    public function __construct(
        protected InsightService $service
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/insights",
     *     tags={"Financial Insights"},
     *     summary="List recent financial/tax insights",
     *     @OA\Parameter(name="category", in="query", @OA\Schema(type="string"), description="NORMATIVA, STRATEGIA, AGEVOLAZIONE, TASSAZIONE, ALTRO"),
     *     @OA\Parameter(name="limit", in="query", @OA\Schema(type="integer"), description="Max 50, defaults to 20"),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function index(Request $request)
    {
        $insights = $this->service->list(
            $request->query('category'),
            $request->query('limit') !== null ? (int) $request->query('limit') : null
        );

        return new ResultResponse($insights);
    }
}
