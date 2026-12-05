<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Goals\StoreFinancialGoalRequest;
use App\Http\Requests\Goals\UpdateFinancialGoalRequest;
use App\Models\FinancialGoal;
use App\Responses\ResultResponse;
use App\Services\FinancialGoalService;
use App\Services\Infrastructure\ProjectionRouteRuntime;
use App\Services\Infrastructure\ProjectionReadCredential;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * @OA\Tag(
 *     name="Financial Goals",
 *     description="Reusable goal + scenario comparison for big financial decisions"
 * )
 */
class FinancialGoalController extends Controller
{
    public function __construct(
        protected FinancialGoalService $goalService
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/goals/suggested-starting-balance",
     *     tags={"Financial Goals"},
     *     summary="Current tracked asset balance, suggested as a goal's starting balance",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function suggestedStartingBalance(Request $request)
    {
        return new ResultResponse(
            ['starting_balance' => $this->goalService->currentTrackedBalance($request->user())],
            'Suggested starting balance computed from tracked assets'
        );
    }

    /**
     * @OA\Get(
     *     path="/api/v1/goals",
     *     tags={"Financial Goals"},
     *     summary="List all financial goals with their scenarios",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="List of goals")
     * )
     */
    public function index(Request $request)
    {
        $goals = $this->goalService->getAll($request->user());

        return new ResultResponse($goals, 'Financial goals retrieved successfully');
    }

    /**
     * @OA\Post(
     *     path="/api/v1/goals",
     *     tags={"Financial Goals"},
     *     summary="Create a new financial goal",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=201, description="Goal created")
     * )
     */
    public function store(StoreFinancialGoalRequest $request)
    {
        $goal = $this->goalService->create($request->user(), $request->toDto());

        return new ResultResponse($goal, 'Financial goal created successfully', 201);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/goals/{id}",
     *     tags={"Financial Goals"},
     *     summary="Get a financial goal with its scenarios",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Goal details")
     * )
     */
    public function show(Request $request, FinancialGoal $goal)
    {
        $this->authorizeOwner($request, $goal);

        return new ResultResponse($goal->load('scenarios'), 'Financial goal retrieved successfully');
    }

    /**
     * @OA\Put(
     *     path="/api/v1/goals/{id}",
     *     tags={"Financial Goals"},
     *     summary="Update a financial goal",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Goal updated")
     * )
     */
    public function update(UpdateFinancialGoalRequest $request, FinancialGoal $goal)
    {
        $this->authorizeOwner($request, $goal);

        $updatedGoal = $this->goalService->update($goal, $request->toDto());

        return new ResultResponse($updatedGoal, 'Financial goal updated successfully');
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/goals/{id}",
     *     tags={"Financial Goals"},
     *     summary="Delete a financial goal",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Goal deleted")
     * )
     */
    public function destroy(Request $request, FinancialGoal $goal)
    {
        $this->authorizeOwner($request, $goal);

        $this->goalService->delete($goal);

        return new ResultResponse(null, 'Financial goal deleted successfully');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/goals/{id}/projection",
     *     tags={"Financial Goals"},
     *     summary="Month-by-month projected balance per scenario, with the target crossing month",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="months", in="query", @OA\Schema(type="integer", minimum=1, maximum=600), description="Projection horizon in months, defaults to 12"),
     *     @OA\Parameter(name="target_direction", in="query", @OA\Schema(type="string", enum={"at_least","at_most"}), description="Explicit attainment direction; omitted leaves attainment unknown"),
     *     @OA\Response(response=200, description="Projection table")
     * )
     */
    public function projection(Request $request, FinancialGoal $goal)
    {
        app(ProjectionReadCredential::class)->authorize($request->user(), $request->bearerToken());
        $this->authorizeOwner($request, $goal);

        // No default binding: unqualified deployment must deny, not use the legacy engine.
        if (! app()->runningUnitTests() || ! app()->bound(ProjectionRouteRuntime::class)) {
            return \App\Http\Middleware\PrivateDocumentResponse::protect(
                new \App\Responses\ErrorResponse('Projection temporarily unavailable.', 503)
            );
        }

        // The worker rereads this identity and owner under its own admitted transaction.
        return app(ProjectionRouteRuntime::class)->projectHttp(
            $request->user()->id, (string) $goal->getKey(), $request->query()
        );
    }

    private function authorizeOwner(Request $request, FinancialGoal $goal): void
    {
        if ($goal->user_id !== $request->user()->id) {
            throw new AccessDeniedHttpException('This action is unauthorized.');
        }
    }
}
