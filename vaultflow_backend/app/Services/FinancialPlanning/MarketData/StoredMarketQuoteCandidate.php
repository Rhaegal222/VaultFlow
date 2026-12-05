<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;

/** Immutable normalized public candidate. Not a source receipt, valuation, or P2 verified evidence. */
final readonly class StoredMarketQuoteCandidate
{
    public function __construct(
        public string $captureId,
        public string $manifestFingerprint,
        public DateTimeImmutable $recordedAt,
        public PointInTimeQuote $quote,
    ) {}
}
