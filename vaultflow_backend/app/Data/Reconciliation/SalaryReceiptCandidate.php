<?php

declare(strict_types=1);

namespace App\Data\Reconciliation;

use App\Services\Documents\ExactMoney;
use InvalidArgumentException;

/** Prequalified internal evidence; not a public request DTO or proof of verification. */
final readonly class SalaryReceiptCandidate
{
    /** @param list<string> $eligibleObligationIds All eligible obligations in the evaluated scope. */
    public function __construct(
        public int $ownerId,
        public string $movementId,
        public MinorAmount $amount,
        public string $bookingDate,
        public array $eligibleObligationIds,
        public ?string $explicitObligationId = null,
    ) {
        DateRange::date($bookingDate);
        if ($ownerId < 1 || trim($movementId) === '' || $amount->minor <= 0
            || $amount->minor > ExactMoney::MAX_MINOR || ! array_is_list($eligibleObligationIds)
            || count($eligibleObligationIds) > 100) {
            throw new InvalidArgumentException('Invalid qualified salary receipt.');
        }
        $seen = [];
        foreach ($eligibleObligationIds as $id) {
            // Validate before indexing: array_unique(SORT_STRING) would coerce
            // malformed arrays/objects and can raise warnings or PHP errors.
            if (! is_string($id) || trim($id) === '' || isset($seen[$id])) {
                throw new InvalidArgumentException('Invalid salary obligation scope.');
            }
            $seen[$id] = true;
        }
        if ($explicitObligationId !== null && ! in_array($explicitObligationId, $eligibleObligationIds, true)) {
            throw new InvalidArgumentException('Explicit linkage must be within qualified scope.');
        }
    }
}
