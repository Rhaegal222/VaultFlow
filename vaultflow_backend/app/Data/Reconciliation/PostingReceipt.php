<?php

declare(strict_types=1);

namespace App\Data\Reconciliation;

use InvalidArgumentException;

final readonly class PostingReceipt
{
    public function __construct(public string $postingId, public bool $replayed)
    {
        if (trim($postingId) === '') {
            throw new InvalidArgumentException('Missing posting identity.');
        }
    }
}
