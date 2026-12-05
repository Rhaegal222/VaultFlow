<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

/** Deployment secret port. Do not serialize, persist or log its output. */
interface ProviderCredentialSource
{
    public function coinGeckoDemo(): ?string;
}
