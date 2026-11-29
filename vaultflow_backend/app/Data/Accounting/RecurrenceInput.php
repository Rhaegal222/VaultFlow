<?php

declare(strict_types=1);

namespace App\Data\Accounting;

use App\Data\Reconciliation\MinorAmount;
use App\Enums\RecurrenceFrequency;

/** One explicit planning assumption, not a dated or booked cash movement. */
final readonly class RecurrenceInput
{
    public function __construct(
        public MinorAmount $amount,
        public RecurrenceFrequency $frequency,
        public bool $signedAdjustment = false,
    ) {}
}
