<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class MarketQuoteRequest
{
    public MarketDataCapability $capability;

    public function __construct(
        public InstrumentVersion $instrument,
        public string $quoteType,
        public string $delivery,
        public DateTimeImmutable $effectiveCutoff,
        public DateTimeImmutable $knowledgeCutoff,
    ) {
        if ($instrument->effectiveAt > $effectiveCutoff || $instrument->knownAt > $knowledgeCutoff) {
            throw new InvalidArgumentException('Instrument revision is outside the requested cutoffs.');
        }
        $this->capability = MarketDataCapability::quote($instrument->assetClass, $instrument->market,
            $instrument->currency, $quoteType, $delivery);
    }
}
