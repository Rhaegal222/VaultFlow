<?php

namespace App\Data\Goals;

use Spatie\LaravelData\Data;

class FinancialGoalData extends Data
{
    public function __construct(
        public string $name,
        public float $target_amount,
        public ?string $target_date = null,
        /**
         * When omitted, FinancialGoalService fills this in from the user's
         * current tracked asset balances instead of requiring manual entry.
         */
        public ?float $starting_balance = null,
    ) {}
}
