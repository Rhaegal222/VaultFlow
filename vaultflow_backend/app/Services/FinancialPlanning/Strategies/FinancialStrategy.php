<?php

namespace App\Services\FinancialPlanning\Strategies;

interface FinancialStrategy
{
    public function key(): string;

    /** Evaluate a normalized, explicitly dated scenario; no market data is fetched. */
    public function evaluate(array $scenario): array;
}
