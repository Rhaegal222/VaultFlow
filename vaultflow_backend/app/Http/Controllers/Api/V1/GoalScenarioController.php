<?php

namespace App\Http\Controllers\Api\V1;

use App\Data\Goals\GoalScenarioData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Goals\StoreGoalScenarioRequest;
use App\Http\Requests\Goals\UpdateGoalScenarioRequest;
use App\Models\FinancialGoal;
use App\Models\GoalScenario;
use App\Responses\ResultResponse;
use App\Services\GoalScenarioService;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @OA\Tag(
 *     name="Financial Goals",
 *     description="Reusable goal + scenario comparison for big financial decisions"
 * )
 */
class GoalScenarioController extends Controller
{
    public function __construct(
        protected GoalScenarioService $scenarioService
    ) {}

    /**
     * @OA\Post(
     *     path="/api/v1/goals/{goal}/scenarios",
     *     tags={"Financial Goals"},
     *     summary="Add a scenario (e.g. 'optimistic income + option A') to a goal",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=201, description="Scenario created")
     * )
     */
    public function store(StoreGoalScenarioRequest $request, FinancialGoal $goal)
    {
        $this->authorizeGoalOwner($request, $goal);

        $data = GoalScenarioData::from($request->validated());

        $scenario = $this->scenarioService->create($goal, $data);

        return new ResultResponse($scenario, 'Scenario created successfully', 201);
    }

    /**
     * @OA\Put(
     *     path="/api/v1/goals/{goal}/scenarios/{scenario}",
     *     tags={"Financial Goals"},
     *     summary="Update a goal scenario",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Scenario updated")
     * )
     */
    public function update(UpdateGoalScenarioRequest $request, FinancialGoal $goal, GoalScenario $scenario)
    {
        $this->authorizeGoalOwner($request, $goal);
        $this->authorizeScenarioBelongsToGoal($goal, $scenario);

        $data = GoalScenarioData::from($request->validated());

        $updatedScenario = $this->scenarioService->update($scenario, $data);

        return new ResultResponse($updatedScenario, 'Scenario updated successfully');
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/goals/{goal}/scenarios/{scenario}",
     *     tags={"Financial Goals"},
     *     summary="Delete a goal scenario",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Scenario deleted")
     * )
     */
    public function destroy(Request $request, FinancialGoal $goal, GoalScenario $scenario)
    {
        $this->authorizeGoalOwner($request, $goal);
        $this->authorizeScenarioBelongsToGoal($goal, $scenario);

        $this->scenarioService->delete($scenario);

        return new ResultResponse(null, 'Scenario deleted successfully');
    }

    private function authorizeGoalOwner(Request $request, FinancialGoal $goal): void
    {
        if ($goal->user_id !== $request->user()->id) {
            throw new AccessDeniedHttpException('This action is unauthorized.');
        }
    }

    private function authorizeScenarioBelongsToGoal(FinancialGoal $goal, GoalScenario $scenario): void
    {
        if ($scenario->financial_goal_id !== $goal->id) {
            throw new NotFoundHttpException('Scenario not found for this goal.');
        }
    }
}
