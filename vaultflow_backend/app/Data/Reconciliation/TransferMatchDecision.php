<?php

declare(strict_types=1);

namespace App\Data\Reconciliation;

use App\Enums\ReconciliationStatus;

final readonly class TransferMatchDecision
{
    /** @param list<string> $candidateIds Two IDs means at least two candidates, not an exhaustive list. */
    public function __construct(
        public ReconciliationStatus $status,
        public array $candidateIds,
        public ?string $matchedId = null,
        public ?int $residualMinor = null,
    ) {}
}
