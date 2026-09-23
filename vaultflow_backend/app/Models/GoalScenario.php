<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoalScenario extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'financial_goal_id',
        'name',
        'monthly_income',
        'monthly_fixed_expenses',
        'one_time_costs',
        'notes',
    ];

    protected $casts = [
        'monthly_income' => 'decimal:2',
        'monthly_fixed_expenses' => 'decimal:2',
        'one_time_costs' => 'array',
    ];

    public function goal(): BelongsTo
    {
        return $this->belongsTo(FinancialGoal::class, 'financial_goal_id');
    }
}
