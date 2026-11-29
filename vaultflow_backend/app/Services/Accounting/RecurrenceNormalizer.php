<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Accounting\RationalMinorAmount;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\RecurrenceFrequency;
use InvalidArgumentException;

/** BR-03: planning equivalents, independent of dated occurrences. */
final class RecurrenceNormalizer
{
    public function normalize(MinorAmount $amount, RecurrenceFrequency $frequency, bool $signedAdjustment = false): array
    {
        if ($amount->minor < 0 && ! $signedAdjustment) {
            throw new InvalidArgumentException('Negative recurrence requires an explicit adjustment.');
        }
        [$factor, $divisor] = $frequency->annualFactor();
        $numerator = bcmul((string) $amount->minor, (string) $factor, 0);

        return [
            'monthly' => new RationalMinorAmount($numerator, $divisor * 12, $amount->currency, $amount->scale),
            'annual' => new RationalMinorAmount($numerator, $divisor, $amount->currency, $amount->scale),
        ];
    }
}
