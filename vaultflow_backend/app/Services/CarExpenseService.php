<?php

namespace App\Services;

use App\Data\CarExpenseData;
use App\Exceptions\InsufficientBudgetException;
use App\Models\CarExpense;
use App\Repositories\CarExpenseRepository;
use Illuminate\Support\Facades\DB;

class CarExpenseService
{
    public function __construct(
        protected CarExpenseRepository $repository
    ) {}

    public function createExpense(CarExpenseData $data): CarExpense
    {
        // Budget Check logic
        $year = \Carbon\Carbon::parse($data->date)->year;
        
        // Example logic based on request: "sforare il budget di 1000€ annuali"
        // Assuming strict global budget for now, or could be per type.
        // "budget di 1000€ annuali per bollo/assicurazione" usually implies fixed costs.
        
        $currentTotal = $this->repository->getYearlyTotal($year);
        
        if (($currentTotal + $data->amount) > 1000) {
             throw new InsufficientBudgetException(__('messages.car_expense.budget_exceeded', ['limit' => 1000]));
        }

        return DB::transaction(fn() => $this->repository->create($data));
    }
}
