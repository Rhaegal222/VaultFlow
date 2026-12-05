<?php

declare(strict_types=1);

namespace App\Data\Support;

use InvalidArgumentException;

/** Inert revision comparison. No actor permission or transition policy is granted. */
final readonly class SupportTransitionPreview
{
    private const STATES = ['open', 'in_progress', 'resolved', 'closed'];

    private function __construct(
        public string $disposition,
        public ?int $candidateRevision,
    ) {}

    public static function evaluate(
        int $expectedOwner,
        int $ticketOwner,
        string $expectedTicket,
        string $ticketId,
        int $expectedRevision,
        int $currentRevision,
        string $currentState,
        string $requestedState,
    ): self {
        // Scope before conflict or revision disclosure.
        if ($expectedOwner < 1 || $expectedOwner !== $ticketOwner
            || $expectedTicket !== $ticketId
            || preg_match('/\A[A-Za-z0-9._:-]{1,128}\z/', $ticketId) !== 1) {
            return new self('held', null);
        }

        if ($expectedRevision < 1 || $currentRevision < 1
            || ! in_array($currentState, self::STATES, true)
            || ! in_array($requestedState, self::STATES, true)) {
            throw new InvalidArgumentException('Invalid support transition evidence.');
        }

        if ($expectedRevision !== $currentRevision) {
            return new self('conflict', null);
        }

        if ($currentState === $requestedState) {
            return new self('unchanged', null);
        }

        if ($currentRevision === PHP_INT_MAX) {
            return new self('held', null);
        }

        // State graph and owner/staff permissions require separate reviewed policy.
        return new self('policy_held', $currentRevision + 1);
    }

    public function grantsMutation(): bool
    {
        return false;
    }
}
