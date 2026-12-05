<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use InvalidArgumentException;

/** Civil source date, never converted into a fabricated effective timestamp. */
final class FxReferenceDate
{
    public static function validate(string $date): void
    {
        if (! preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $date, $parts)
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new InvalidArgumentException('Invalid FX reference date.');
        }
    }
}
