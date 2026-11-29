<?php

declare(strict_types=1);

namespace App\Data\Reconciliation;

use DateTimeImmutable;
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
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value || str_starts_with($value, '0000')) {
            throw new InvalidArgumentException('Invalid calendar date.');
        }

        return $date;
    }
}
