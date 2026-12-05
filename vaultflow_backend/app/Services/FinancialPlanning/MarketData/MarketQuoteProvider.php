<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

interface MarketQuoteProvider extends MarketDataProvider
{
    public function quote(MarketQuoteRequest $request): PointInTimeQuote|MarketDataFailure;
}
