<?php

declare(strict_types=1);

namespace App\Data\Entitlement;

use InvalidArgumentException;

/**
 * Synthetic event identity and ordering evidence, not provider authentication.
 * Digests are supplied evidence, not verified signatures.
 */
final readonly class EntitlementEventIdentity
{
    public function __construct(
        public int $ownerId,
        public string $stream,
        public string $eventId,
        public int $sequence,
        public string $digest,
    ) {
        if ($ownerId < 1 || $sequence < 1
            || preg_match('/\A[A-Za-z0-9._:-]{1,128}\z/', $stream) !== 1
            || preg_match('/\A[A-Za-z0-9._:-]{1,128}\z/', $eventId) !== 1
            || preg_match('/\A[0-9a-f]{64}\z/', $digest) !== 1) {
            throw new InvalidArgumentException('Invalid entitlement event identity.');
        }
    }

    /**
     * Compare against a retained head and an independently located event identity.
     * A missing historical lookup is not proof of global uniqueness.
     * No result authorizes a write or access.
     */
    public function classify(
        int $expectedOwner,
        string $expectedStream,
        ?self $head,
        ?self $retainedEvent,
    ): string {
        if ($expectedOwner !== $this->ownerId || $expectedStream !== $this->stream) {
            return 'held';
        }

        foreach ([$head, $retainedEvent] as $prior) {
            if ($prior !== null
                && ($prior->ownerId !== $expectedOwner || $prior->stream !== $expectedStream)) {
                return 'held';
            }
        }

        if ($retainedEvent !== null && $retainedEvent->eventId !== $this->eventId) {
            return 'held';
        }

        if ($retainedEvent !== null
            && ($head === null || $retainedEvent->sequence > $head->sequence
                || ($retainedEvent->sequence === $head->sequence
                    && ($retainedEvent->eventId !== $head->eventId
                        || ! hash_equals($retainedEvent->digest, $head->digest)))
                || ($retainedEvent->eventId === $head->eventId
                    && $retainedEvent->sequence !== $head->sequence))) {
            return 'held';
        }

        $prior = $retainedEvent ?? ($head?->eventId === $this->eventId ? $head : null);
        if ($prior !== null) {
            return $prior->sequence === $this->sequence
                && hash_equals($prior->digest, $this->digest) ? 'replay' : 'conflict';
        }

        if ($head === null) {
            return 'held';
        }

        if ($this->sequence < $head->sequence) {
            return 'stale';
        }

        if ($this->sequence === $head->sequence) {
            return 'conflict';
        }

        // Do not assume gaps are safe, or overflow at the largest integer.
        return $this->sequence - $head->sequence === 1 ? 'candidate' : 'held';
    }

    public function grantsAccess(): bool
    {
        return false;
    }
}
