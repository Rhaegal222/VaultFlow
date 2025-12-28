<?php

namespace App\Repositories;

use App\Models\CarExpense;
use App\Data\CarExpenseData;
use Illuminate\Database\Eloquent\Collection;

class CarExpenseRepository
{
    public function create(CarExpenseData $data): CarExpense
    {
        return CarExpense::create($data->toArray());
    }

    public function getYearlyTotal(int $year): float
    {
        return (float) CarExpense::whereYear('date', $year)->sum('amount');
    }
    
    public function getYearlyTotalByType(int $year, string $type): float
    {
        return (float) CarExpense::whereYear('date', $year)
            ->where('type', $type)
            ->sum('amount');
    }
}
