<?php

declare(strict_types=1);

namespace App\Contracts\Goal;

use App\Models\FinancialGoal;
use App\Models\GoalScenario;

/**
 * Storage contract for the GoalScenario entity of the Goal module.
 * GoalScenarioRepository is the only class authorized to implement this
 * using Eloquent.
 */
interface GoalScenarioInterface
{
    public function create(FinancialGoal $goal, array $data): GoalScenario;

    public function update(GoalScenario $scenario, array $data): GoalScenario;

    public function delete(GoalScenario $scenario): void;
}
