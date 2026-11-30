<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

interface ProviderHttpClient
{
    public function get(ProviderHttpEndpoint $endpoint, string $url, int $timeoutMilliseconds, int $maxResponseBytes, ?string $authentication = null): ProviderHttpResponse|MarketDataFailure;
}
