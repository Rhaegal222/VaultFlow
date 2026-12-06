<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;

/** Global public candidate, not an owned P2 FX evidence revision. */
final readonly class StoredFxRateCandidate
{
    public function __construct(
        public string $captureId,
        public string $manifestFingerprint,
        public string $delivery,
        public DateTimeImmutable $recordedAt,
        public DateTimeImmutable $requestedEffectiveCutoff,
        public DateTimeImmutable $requestedKnowledgeCutoff,
        public FxRateCandidate $rate,
    ) {}
}
