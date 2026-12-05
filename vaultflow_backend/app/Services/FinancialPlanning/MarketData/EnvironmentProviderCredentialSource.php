<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

/** Fixed deployment variable only. No user-supplied key name or secret stored in object state. */
final class EnvironmentProviderCredentialSource implements ProviderCredentialSource
{
    public function coinGeckoDemo(): ?string
    {
        $value = getenv('VAULTFLOW_COINGECKO_DEMO_KEY');

        return is_string($value) && $value !== '' ? $value : null;
    }
}
