<?php

declare(strict_types=1);

namespace App\Enums;

enum RecurrenceFrequency: string
{
    case Weekly = 'weekly';
    case Biweekly = 'biweekly';
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Semiannual = 'semiannual';
    case Annual = 'annual';
    case Biennial = 'biennial';

    /** Exact annual planning factor (not an actual calendar count). */
    public function annualFactor(): array
    {
        return match ($this) {
            self::Weekly => [52, 1],
            self::Biweekly => [26, 1],
            self::Monthly => [12, 1],
            self::Quarterly => [4, 1],
            self::Semiannual => [2, 1],
            self::Annual => [1, 1],
            self::Biennial => [1, 2],
        };
    }

    public function intervalMonths(): ?int
    {
        return match ($this) {
            self::Weekly, self::Biweekly => null,
            self::Monthly => 1,
            self::Quarterly => 3,
            self::Semiannual => 6,
            self::Annual => 12,
            self::Biennial => 24,
        };
    }
}
