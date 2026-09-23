<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Goal\FinancialGoalInterface;
use App\Models\FinancialGoal;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class FinancialGoalRepository implements FinancialGoalInterface
{
    public function getAll(User $user): Collection
    {
        return $user->goals()->with('scenarios')->latest()->get();
    }

    public function create(array $data): FinancialGoal
    {
        return FinancialGoal::create($data);
    }

    public function update(FinancialGoal $goal, array $data): FinancialGoal
    {
        $goal->update($data);

        return $goal->refresh();
    }

    public function delete(FinancialGoal $goal): void
    {
        $goal->delete();
    }
}
