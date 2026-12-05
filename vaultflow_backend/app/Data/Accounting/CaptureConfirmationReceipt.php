<?php

declare(strict_types=1);

namespace App\Data\Accounting;

/** Identity of the committed canonical posting (or its exact authorized replay). */
final readonly class CaptureConfirmationReceipt
{
    public function __construct(
        public string $draftId,
        public int $revision,
        public string $postingId,
        public bool $replayed,
    ) {}
}
