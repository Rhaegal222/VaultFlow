<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

interface FxRateProvider extends MarketDataProvider
{
    public function rate(FxRateRequest $request): FxRateCandidate|MarketDataFailure;
}
