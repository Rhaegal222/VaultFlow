<?php

declare(strict_types=1);

namespace App\Data\Reconciliation;

use DateTimeImmutable;
use InvalidArgumentException;

final readonly class EvidenceReference
{
    public function __construct(
        public int $ownerId,
        public string $sourceId,
        public string $revisionId,
        public DateTimeImmutable $effectiveAt,
        public DateTimeImmutable $knownAt,
        public ?DateTimeImmutable $verifiedAt = null,
    ) {
        if ($ownerId < 1 || trim($sourceId) === '' || trim($revisionId) === ''
            || ($verifiedAt !== null && $verifiedAt < $knownAt)) {
            throw new InvalidArgumentException('Invalid evidence reference.');
        }
    }

    public function availableAt(DateTimeImmutable $effectiveCutoff, DateTimeImmutable $knowledgeCutoff): bool
    {
        return $this->effectiveAt <= $effectiveCutoff && $this->knownAt <= $knowledgeCutoff;
    }

    public function verifiedAtCutoff(DateTimeImmutable $knowledgeCutoff): bool
    {
        return $this->verifiedAt !== null && $this->verifiedAt <= $knowledgeCutoff;
    }
}
