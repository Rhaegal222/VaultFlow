<?php

namespace App\Repositories;

use App\Models\FinancialGoal;
use App\Models\GoalScenario;

class GoalScenarioRepository
{
    public function create(FinancialGoal $goal, array $data): GoalScenario
    {
        return $goal->scenarios()->create($data);
    }

    public function update(GoalScenario $scenario, array $data): GoalScenario
    {
        $scenario->update($data);

        return $scenario->refresh();
    }

    public function delete(GoalScenario $scenario): void
    {
        $scenario->delete();
    }
}
