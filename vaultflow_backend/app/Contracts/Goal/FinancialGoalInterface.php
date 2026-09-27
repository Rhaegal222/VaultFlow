<?php

declare(strict_types=1);

namespace App\Contracts\Goal;

use App\Models\FinancialGoal;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Storage contract for the FinancialGoal entity of the Goal module.
 * FinancialGoalRepository is the only class authorized to implement this
 * using Eloquent.
 */
interface FinancialGoalInterface
{
    public function getAll(User $user): Collection;

    public function create(array $data): FinancialGoal;

    public function update(FinancialGoal $goal, array $data): FinancialGoal;

    public function delete(FinancialGoal $goal): void;
}
