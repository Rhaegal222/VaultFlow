<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Goal\GoalScenarioInterface;
use App\Data\Goals\GoalScenarioData;
use App\Models\FinancialGoal;
use App\Models\GoalScenario;
use Illuminate\Support\Facades\DB;

readonly class GoalScenarioService
{
    public function __construct(
        protected GoalScenarioInterface $repository
    ) {}

    public function create(FinancialGoal $goal, GoalScenarioData $data): GoalScenario
    {
        return DB::transaction(fn () => $this->repository->create($goal, $data->toArray()));
    }

    public function update(GoalScenario $scenario, GoalScenarioData $data): GoalScenario
    {
        return DB::transaction(fn () => $this->repository->update($scenario, $data->toArray()));
    }

    public function delete(GoalScenario $scenario): void
    {
        DB::transaction(fn () => $this->repository->delete($scenario));
    }
}
