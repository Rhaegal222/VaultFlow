<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;

/** Direction is explicit: quote currency units per one base currency unit. No implied inverse/parity. */
final readonly class FxRateRequest
{
    public MarketDataCapability $capability;

    public function __construct(
        public string $baseCurrency,
        public string $quoteCurrency,
        public string $delivery,
        public DateTimeImmutable $effectiveCutoff,
        public DateTimeImmutable $knowledgeCutoff,
    ) {
        $this->capability = MarketDataCapability::fx($baseCurrency, $quoteCurrency, $delivery);
    }
}
