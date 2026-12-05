<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

/** Candidate quality only. Neither freshness nor a digest qualifies a reference rate. */
final readonly class FxRateSelection
{
    public function __construct(public string $status, public ?StoredFxRateCandidate $candidate, public ?int $age,
        public string $ageUnit) {}
}
