<?php

declare(strict_types=1);

namespace App\Data\Reconciliation;

use InvalidArgumentException;

/** A reference to a staged revision. P3 must reauthorize, lock, and validate it. */
final readonly class PostingRequest
{
    public function __construct(
        public int $ownerId,
        public string $stagedMovementId,
        public string $expectedRevisionId,
        public string $operationKey,
        public string $payloadDigest,
    ) {
        if ($ownerId < 1 || trim($stagedMovementId) === '' || trim($expectedRevisionId) === ''
            || trim($operationKey) === '' || ! preg_match('/^[a-f0-9]{64}$/D', $payloadDigest)) {
            throw new InvalidArgumentException('Invalid posting request.');
        }
    }
}
