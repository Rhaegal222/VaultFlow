<?php

declare(strict_types=1);

namespace App\Data\Entitlement;

use DateTimeImmutable;

/**
 * Untrusted temporal evidence only. A compatible window is not a grant.
 * Provider verification, current owner authority and event ordering are separate.
 */
final readonly class EntitlementWindowPreview
{
    private function __construct(public bool $temporallyCompatible) {}

    public static function evaluate(
        int $requestedOwner,
        int $evidenceOwner,
        DateTimeImmutable $now,
        ?DateTimeImmutable $effectiveAt,
        ?DateTimeImmutable $expiresAt,
        ?DateTimeImmutable $observedAt,
        ?DateTimeImmutable $freshUntil,
    ): self {
        return new self(
            $requestedOwner > 0
            && $requestedOwner === $evidenceOwner
            && $effectiveAt !== null
            && $expiresAt !== null
            && $observedAt !== null
            && $freshUntil !== null
            && $effectiveAt <= $now
            && $now < $expiresAt
            && $observedAt <= $now
            && $now < $freshUntil
        );
    }

    public function grantsAccess(): bool
    {
        return false;
    }
}
