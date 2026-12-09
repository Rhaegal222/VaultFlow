<?php

declare(strict_types=1);

namespace App\Services\Auth;

use RuntimeException;

/**
 * Internal signal only: a presented credential matches an already-consumed
 * credential in the consumption ledger (GAP-26-01, issue #26). Never thrown
 * to a client; callers revoke the affected family in a separate transaction
 * and then deny fail-closed. Carries only the family id, never bearer evidence.
 */
final class ConsumedCredentialReuseException extends RuntimeException
{
    public function __construct(
        public readonly string $sessionId,
    ) {
        parent::__construct('Consumed device credential presented again.');
    }
}
