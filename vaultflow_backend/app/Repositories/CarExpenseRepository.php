<?php

namespace App\Repositories;

use App\Models\CarExpense;
use App\Models\User;
use App\Data\CarExpenseData;

class CarExpenseRepository
{
    public function create(User $user, CarExpenseData $data): CarExpense
    {
        $expense = new CarExpense($data->toArray());
        $expense->user_id = $user->getKey();
        $expense->save();

        return $expense;
    }

    public function getYearlyTotal(User $user, int $year): string
    {
        return (string) CarExpense::where('user_id', $user->getKey())
            ->whereYear('date', $year)->sum('amount');
    }

    public function getYearlyTotalByType(User $user, int $year, string $type): string
    {
        return (string) CarExpense::where('user_id', $user->getKey())
            ->whereYear('date', $year)->where('type', $type)->sum('amount');
    }
}
