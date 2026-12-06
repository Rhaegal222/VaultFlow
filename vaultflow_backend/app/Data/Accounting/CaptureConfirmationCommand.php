<?php

declare(strict_types=1);

namespace App\Data\Accounting;

use Illuminate\Support\Str;
use InvalidArgumentException;

/** Explicit reviewed revision identity only; no posting key or account override. */
final readonly class CaptureConfirmationCommand
{
    public function __construct(
        public string $draftId,
        public int $revision,
        public string $expectedDraftDigest,
        mixed $explicitConfirmation,
    ) {
        if (! Str::isUuid($draftId) || strtolower($draftId) !== $draftId
            || $revision < 1 || $revision > 2147483647
            || ! preg_match('/^[0-9a-f]{64}$/D', $expectedDraftDigest)
            || $explicitConfirmation !== true) {
            throw new InvalidArgumentException('Invalid capture confirmation command.');
        }
    }
}
