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
        public ?string $referenceOn = null,
    ) {
        if ($referenceOn !== null) {
            FxReferenceDate::validate($referenceOn);
            if ($delivery !== 'historical' || $referenceOn > $effectiveCutoff->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d')) {
                throw new \InvalidArgumentException('Civil FX requests require a historical date within the cutoff.');
            }
        }
        $this->capability = MarketDataCapability::fx($baseCurrency, $quoteCurrency, $delivery);
    }
}
