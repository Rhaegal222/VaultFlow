<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Reconciliation\DateRange;
use App\Enums\InvalidMonthDayPolicy;
use App\Enums\RecurrenceFrequency;
use InvalidArgumentException;

/** BR-03 date-only schedule; no holiday adjustment or implicit month-day rule. */
final class CalendarSchedule
{
    public const MAX_STEPS = 10000;

    public function dates(string $anchor, RecurrenceFrequency $frequency, DateRange $range, InvalidMonthDayPolicy $policy, ?string $endsOn = null): array
    {
        $origin = DateRange::date($anchor);
        if ($endsOn !== null) {
            DateRange::date($endsOn);
            if ($endsOn < $anchor) {
                throw new InvalidArgumentException('Recurrence ends before its anchor.');
            }
        }
        $end = DateRange::date($endsOn === null ? $range->end : min($range->end, $endsOn));
        if ($origin > $end) {
            return [];
        }
        $months = $frequency->intervalMonths();
        $days = $frequency === RecurrenceFrequency::Weekly ? 7 : 14;
        $year = (int) $origin->format('Y');
        $month = (int) $origin->format('n');
        $day = (int) $origin->format('j');
        $dates = [];
        for ($step = 0; $step < self::MAX_STEPS; $step++) {
            if ($months === null) {
                $date = $origin->modify('+'.($step * $days).' days');
                if ($date > $end) {
                    return $dates;
                }
            } else {
                $index = $year * 12 + $month - 1 + $step * $months;
                $targetYear = intdiv($index, 12);
                $targetMonth = $index % 12 + 1;
                if ($targetYear > 9999) {
                    return $dates;
                }
                $first = DateRange::date(sprintf('%04d-%02d-01', $targetYear, $targetMonth));
                if ($first > $end) {
                    return $dates;
                }
                $lastDay = (int) $first->format('t');
                if ($day > $lastDay) {
                    if ($policy === InvalidMonthDayPolicy::Skip) {
                        continue;
                    }
                    if ($policy === InvalidMonthDayPolicy::Reject) {
                        throw new InvalidArgumentException('Anchor day does not exist in a scheduled month.');
                    }
                }
                $date = $first->setDate($targetYear, $targetMonth, min($day, $lastDay));
                if ($date > $end) {
                    return $dates;
                }
            }
            $formatted = $date->format('Y-m-d');
            if ($formatted >= $range->start) {
                $dates[] = $formatted;
            }
        }

        throw new InvalidArgumentException('Schedule exceeds the supported computation limit.');
    }
}
