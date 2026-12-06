<?php

declare(strict_types=1);

namespace App\Data\Entitlement;

use DateTimeImmutable;

/**
 * Diagnostic projection only, never persisted or used for authorization.
 * A provider outage is not evidence of cancellation.
 */
final readonly class EntitlementProjectionPreview
{
    private function __construct(
        public ?string $declaredState,
        public string $disposition,
    ) {}

    public static function evaluate(
        int $expectedOwner,
        string $expectedStream,
        ?EntitlementEventIdentity $head,
        ?EntitlementEventIdentity $retainedEvent,
        ?EntitlementEventIdentity $incoming,
        ?string $declaredState,
        DateTimeImmutable $now,
        ?DateTimeImmutable $effectiveAt,
        ?DateTimeImmutable $expiresAt,
        ?DateTimeImmutable $observedAt,
        ?DateTimeImmutable $freshUntil,
    ): self {
        if ($incoming === null || $expectedOwner !== $incoming->ownerId
            || $expectedStream !== $incoming->stream) {
            return new self(null, 'held');
        }

        $ordering = $incoming->classify($expectedOwner, $expectedStream, $head, $retainedEvent);
        if ($ordering !== 'candidate') {
            return new self(null, $ordering);
        }

        if (! in_array($declaredState, ['active', 'cancelled', 'revoked'], true)) {
            return new self(null, 'held');
        }

        // Even a declared revocation is not a verified provider event.
        // Do not infer the effective cancellation policy.
        if ($declaredState !== 'active') {
            return new self($declaredState, 'held');
        }

        $window = EntitlementWindowPreview::evaluate(
            $expectedOwner, $incoming->ownerId, $now,
            $effectiveAt, $expiresAt, $observedAt, $freshUntil,
        );

        return new self('active', $window->temporallyCompatible ? 'candidate' : 'held');
    }

    public function verifiedState(): ?string
    {
        return null;
    }

    public function grantsAccess(): bool
    {
        return false;
    }
}
