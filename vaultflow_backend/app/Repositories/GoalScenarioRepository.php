<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Goal\GoalScenarioInterface;
use App\Models\FinancialGoal;
use App\Models\GoalScenario;

class GoalScenarioRepository implements GoalScenarioInterface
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
