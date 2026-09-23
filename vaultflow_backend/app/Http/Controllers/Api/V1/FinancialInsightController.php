<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FinancialInsight;
use App\Responses\ResultResponse;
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
        $query = FinancialInsight::query()->orderByDesc('published_at');

        if ($category = $request->query('category')) {
            $query->where('category', strtoupper($category));
        }

        $limit = min((int) $request->query('limit', 20), 50);

        return new ResultResponse(
            $query->limit($limit)->get([
                'id', 'source_name', 'source_url', 'title',
                'summary', 'category', 'published_at',
            ])
        );
    }
}
