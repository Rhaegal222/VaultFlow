<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Goal\FinancialGoalInterface;
use App\Data\Goals\FinancialGoalData;
use App\Models\FinancialGoal;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

readonly class FinancialGoalService
{
    public function __construct(
        protected FinancialGoalInterface $repository,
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

        return DB::transaction(fn () => $this->repository->create($attributes));
    }

    public function update(FinancialGoal $goal, FinancialGoalData $data): FinancialGoal
    {
        $attributes = $data->toArray();

        if ($attributes['starting_balance'] === null) {
            unset($attributes['starting_balance']);
        }

        return DB::transaction(fn () => $this->repository->update($goal, $attributes));
    }

    public function delete(FinancialGoal $goal): void
    {
        DB::transaction(fn () => $this->repository->delete($goal));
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
