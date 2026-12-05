<?php

declare(strict_types=1);

namespace App\Data\Reconciliation;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final readonly class DateRange
{
    public function __construct(public string $start, public string $end)
    {
        self::date($start);
        self::date($end);
        if ($start > $end) {
            throw new InvalidArgumentException('Invalid interval.');
        }
    }

    public static function date(string $value): DateTimeImmutable
    {
        // A date-only interval uses the Gregorian calendar, not a local clock.
        // UTC prevents DST and skipped local days from changing date arithmetic.
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));
        if ($date === false || $date->format('Y-m-d') !== $value || str_starts_with($value, '0000')) {
            throw new InvalidArgumentException('Invalid calendar date.');
        }

        return $date;
    }
}
