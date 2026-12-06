<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

interface ProviderTransportStore
{
    /** Explicit deployment-time binding. A different fingerprint for the same version is rejected. */
    public function bind(ProviderTransportManifest $manifest): void;

    /** Atomically consumes one attempt, or fails closed on unbound/mismatched manifest or exhausted quota. */
    public function acquire(ProviderTransportManifest $manifest): ?MarketDataFailure;
}
