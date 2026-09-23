<?php

namespace App\Services;

use App\Data\Goals\GoalScenarioData;
use App\Models\FinancialGoal;
use App\Models\GoalScenario;
use App\Repositories\GoalScenarioRepository;

class GoalScenarioService
{
    public function __construct(
        protected GoalScenarioRepository $repository
    ) {}

    public function create(FinancialGoal $goal, GoalScenarioData $data): GoalScenario
    {
        return $this->repository->create($goal, $data->toArray());
    }

    public function update(GoalScenario $scenario, GoalScenarioData $data): GoalScenario
    {
        return $this->repository->update($scenario, $data->toArray());
    }

    public function delete(GoalScenario $scenario): void
    {
        $this->repository->delete($scenario);
    }
}
