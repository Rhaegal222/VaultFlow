<?php

namespace App\Data\Goals;

use Spatie\LaravelData\Data;

class GoalScenarioData extends Data
{
    public function __construct(
        public string $name,
        public float $monthly_income = 0.0,
        public float $monthly_fixed_expenses = 0.0,
        /**
         * @var array<int, array{month_offset: int, amount: float, label?: string}>|null
         */
        public ?array $one_time_costs = [],
        public ?string $notes = null,
    ) {}
}
