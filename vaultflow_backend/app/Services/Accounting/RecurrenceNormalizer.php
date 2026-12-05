<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Accounting\RationalMinorAmount;
use App\Data\Accounting\RecurrenceInput;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\RecurrenceFrequency;
use InvalidArgumentException;

/** BR-03: planning equivalents, independent of dated occurrences. */
final class RecurrenceNormalizer
{
    public function normalize(MinorAmount $amount, RecurrenceFrequency $frequency, bool $signedAdjustment = false): array
    {
        return $this->normalizeRational(new RationalMinorAmount((string) $amount->minor, 1, $amount->currency, $amount->scale),
            $frequency, $signedAdjustment);
    }

    /** BR-03 planning equivalents of an exact fractional minor-unit mean, without prior rounding. */
    public function normalizeRational(RationalMinorAmount $amount, RecurrenceFrequency $frequency, bool $signedAdjustment = false): array
    {
        if (bccomp($amount->numerator, '0', 0) < 0 && ! $signedAdjustment) {
            throw new InvalidArgumentException('Negative recurrence requires an explicit adjustment.');
        }
        [$factor, $divisor] = $frequency->annualFactor();
        if ($amount->denominator > intdiv(PHP_INT_MAX, $divisor * 12)) {
            throw new InvalidArgumentException('Recurrence denominator exceeds the supported range.');
        }
        $numerator = bcmul($amount->numerator, (string) $factor, 0);
        $denominator = $amount->denominator * $divisor;

        return [
            'monthly' => new RationalMinorAmount($numerator, $denominator * 12, $amount->currency, $amount->scale),
            'annual' => new RationalMinorAmount($numerator, $denominator, $amount->currency, $amount->scale),
        ];
    }

    public const MAX_AGGREGATE_ITEMS = 10000;

    /**
     * BR-03: sum exact planning equivalents before any rounding.
     * Empty input is the sum of an explicitly supplied empty plan, not observed coverage.
     *
     * @param iterable<RecurrenceInput> $items
     * @return array{monthly:RationalMinorAmount,annual:RationalMinorAmount,count:int}
     */
    public function aggregate(iterable $items, string $currency, int $scale): array
    {
        $denomination = new MinorAmount(0, $currency, $scale);
        // All seven canonical annual factors have denominator 1 or 2.
        // Use the common annual denominator 2 and monthly denominator 24.
        $annualNumerator = '0';
        $count = 0;
        foreach ($items as $item) {
            if (++$count > self::MAX_AGGREGATE_ITEMS) {
                throw new InvalidArgumentException('Recurrence aggregate exceeds the supported item limit.');
            }
            if (! $item instanceof RecurrenceInput || ! $denomination->compatibleWith($item->amount)) {
                throw new InvalidArgumentException('Recurrence input must have the requested currency and scale.');
            }
            $annual = $this->normalize($item->amount, $item->frequency, $item->signedAdjustment)['annual'];
            if (2 % $annual->denominator !== 0) {
                throw new InvalidArgumentException('Unsupported recurrence denominator.');
            }
            $annualNumerator = bcadd($annualNumerator, bcmul($annual->numerator,
                (string) intdiv(2, $annual->denominator), 0), 0);
        }

        return [
            'monthly' => new RationalMinorAmount($annualNumerator, 24, $currency, $scale),
            'annual' => new RationalMinorAmount($annualNumerator, 2, $currency, $scale),
            'count' => $count,
        ];
    }
}
