<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

interface MarketDataProvider
{
    public function definition(): MarketDataProviderDefinition;
}
