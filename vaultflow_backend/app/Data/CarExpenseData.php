<?php

namespace App\Data;

use Spatie\LaravelData\Data;

class CarExpenseData extends Data
{
    public function __construct(
        public string $type,
        public float $amount,
        public string $description,
        public string $date,
    ) {}
}
