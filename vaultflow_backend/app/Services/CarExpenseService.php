<?php

namespace App\Services;

use App\Data\CarExpenseData;
use App\Exceptions\InsufficientBudgetException;
use App\Models\CarExpense;
use App\Models\User;
use App\Repositories\CarExpenseRepository;
use Illuminate\Support\Facades\DB;

class CarExpenseService
{
    public function __construct(protected CarExpenseRepository $repository) {}

    public function createExpense(User $user, CarExpenseData $data): CarExpense
    {
        return DB::transaction(function () use ($user, $data) {
            $owner = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $year = \Carbon\Carbon::parse($data->date)->year;
            $limit = $owner->car_expense_budget_cents;
            if ($limit !== null) {
                $total = $this->repository->getYearlyTotal($owner, $year);
                $amount = number_format($data->amount, 2, '.', '');
                $sumCents = bcmul(bcadd($total, $amount, 2), '100', 0);
                if (bccomp($sumCents, (string) $limit, 0) > 0) {
                    throw new InsufficientBudgetException(__('messages.car_expense.budget_exceeded', [
                        'limit' => bcdiv((string) $limit, '100', 2) + 0,
                    ]));
                }
            }

            return $this->repository->create($owner, $data);
        });
    }
}
