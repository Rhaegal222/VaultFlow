<?php

namespace App\Services;

use App\Data\Goals\FinancialGoalData;
use App\Models\FinancialGoal;
use App\Models\User;
use App\Repositories\FinancialGoalRepository;
use Illuminate\Database\Eloquent\Collection;

class FinancialGoalService
{
    public function __construct(
        protected FinancialGoalRepository $repository,
        protected AssetService $assetService
    ) {}

    public function getAll(User $user): Collection
    {
        return $this->repository->getAll($user);
    }

    public function create(User $user, FinancialGoalData $data): FinancialGoal
    {
        $attributes = array_merge($data->toArray(), ['user_id' => $user->id]);

        if ($attributes['starting_balance'] === null) {
            $attributes['starting_balance'] = $this->currentTrackedBalance($user);
        }

        return $this->repository->create($attributes);
    }

    public function update(FinancialGoal $goal, FinancialGoalData $data): FinancialGoal
    {
        $attributes = $data->toArray();

        if ($attributes['starting_balance'] === null) {
            unset($attributes['starting_balance']);
        }

        return $this->repository->update($goal, $attributes);
    }

    public function delete(FinancialGoal $goal): void
    {
        $this->repository->delete($goal);
    }

    /**
     * Sum of the user's currently tracked asset balances (liquidity, investments, etc).
     * Used to prefill a goal's starting_balance instead of requiring manual re-entry,
     * and exposed via GET /goals/suggested-starting-balance for the frontend to prefill forms.
     */
    public function currentTrackedBalance(User $user): float
    {
        return (float) $this->assetService->getAll($user)
            ->where('tracking_enabled', true)
            ->sum(fn ($asset) => (float) $asset->balance);
    }
}
