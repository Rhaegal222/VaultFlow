<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

/** Diagnostic selection only. No verified price, posting, or qualification authority. */
final readonly class MarketQuoteSelection
{
    public function __construct(
        public string $status,
        public ?StoredMarketQuoteCandidate $candidate,
        public ?string $freshness,
        public ?string $failureReason,
        public bool $newerInvalidated,
    ) {}
}
