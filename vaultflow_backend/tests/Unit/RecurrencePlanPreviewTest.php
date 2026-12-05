<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Accounting\RecurrenceInput;
use App\Data\Reconciliation\DateRange;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\InvalidMonthDayPolicy;
use App\Enums\RecurrenceFrequency;
use App\Services\Accounting\CalendarSchedule;
use App\Services\Accounting\RecurrenceNormalizer;
use App\Services\Accounting\RecurrencePlanPreview;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class RecurrencePlanPreviewTest extends TestCase
{
    private function reader(): RecurrencePlanPreview
    {
        return new RecurrencePlanPreview(new RecurrenceNormalizer(), new CalendarSchedule());
    }

    public function test_all_seven_frequencies_distinguish_dated_counts_and_normalized_factors(): void
    {
        $range = new DateRange('2024-01-01', '2024-12-31');
        $counts = [53, 27, 12, 4, 2, 1, 1];
        $factors = [['52', '1'], ['26', '1'], ['12', '1'], ['4', '1'], ['2', '1'], ['1', '1'], ['1', '2']];
        $totals = ['901', '459', '204', '68', '34', '17', '17'];
        $annualNumerators = ['884', '442', '204', '68', '34', '17', '17'];
        foreach (RecurrenceFrequency::cases() as $i => $frequency) {
            $result = $this->reader()->preview(new RecurrenceInput(new MinorAmount(17, 'EUR', 2), $frequency),
                '2024-01-01', $range, InvalidMonthDayPolicy::Reject);
            self::assertSame($counts[$i], $result['schedule']['occurrence_count']);
            self::assertSame($totals[$i], $result['schedule']['planned_total_minor']);
            self::assertSame(['numerator' => $annualNumerators[$i], 'denominator' => $factors[$i][1]],
                $result['normalized_equivalents']['annual_minor']);
            self::assertSame(['numerator' => $annualNumerators[$i], 'denominator' => $i === 6 ? '24' : '12'],
                $result['normalized_equivalents']['monthly_minor']);
            self::assertSame('2024-01-01', $result['schedule']['occurrences'][0]['due_on']);
            self::assertSame('17', $result['schedule']['occurrences'][0]['planned_minor']);
            self::assertNull($result['actual_minor']);
            self::assertFalse($result['actual_coverage_known']);
            self::assertFalse($result['posting_authority']);
            self::assertSame($result, json_decode(json_encode($result, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR));
        }
    }

    public function test_month_end_leap_and_inclusive_end_policy_are_preserved(): void
    {
        $input = new RecurrenceInput(new MinorAmount(29, 'EUR', 2), RecurrenceFrequency::Monthly);
        $range = new DateRange('2024-01-01', '2024-05-31');
        $clamped = $this->reader()->preview($input, '2024-01-31', $range, InvalidMonthDayPolicy::Clamp, '2024-04-30');
        self::assertSame(['2024-01-31', '2024-02-29', '2024-03-31', '2024-04-30'],
            array_column($clamped['schedule']['occurrences'], 'due_on'));
        self::assertSame('116', $clamped['schedule']['planned_total_minor']);
        $skipped = $this->reader()->preview($input, '2024-01-31', $range, InvalidMonthDayPolicy::Skip, '2024-04-30');
        self::assertSame(['2024-01-31', '2024-03-31'], array_column($skipped['schedule']['occurrences'], 'due_on'));
        self::assertSame('58', $skipped['schedule']['planned_total_minor']);
        self::assertSame($clamped['normalized_equivalents'], $skipped['normalized_equivalents']);
        $this->expectException(InvalidArgumentException::class);
        $this->reader()->preview($input, '2024-01-31', $range, InvalidMonthDayPolicy::Reject);
    }

    public function test_empty_dated_window_is_zero_planned_but_not_zero_actual(): void
    {
        $result = $this->reader()->preview(new RecurrenceInput(new MinorAmount(43, 'JPY', 0), RecurrenceFrequency::Annual),
            '2023-08-13', new DateRange('2024-01-01', '2024-02-29'), InvalidMonthDayPolicy::Clamp);
        self::assertSame([], $result['schedule']['occurrences']);
        self::assertSame(0, $result['schedule']['occurrence_count']);
        self::assertSame('0', $result['schedule']['planned_total_minor']);
        self::assertSame(['numerator' => '43', 'denominator' => '12'], $result['normalized_equivalents']['monthly_minor']);
        self::assertNull($result['actual_minor']);
    }

    public function test_large_totals_and_signed_adjustments_remain_exact_strings(): void
    {
        $input = new RecurrenceInput(new MinorAmount(-PHP_INT_MAX, 'EUR', 2), RecurrenceFrequency::Weekly, true);
        $result = $this->reader()->preview($input, '2024-01-01',
            new DateRange('2024-01-01', '2024-01-08'), InvalidMonthDayPolicy::Reject);
        self::assertSame('-18446744073709551614', $result['schedule']['planned_total_minor']);
        self::assertSame((string) -PHP_INT_MAX, $result['schedule']['occurrences'][0]['planned_minor']);
        self::assertTrue($result['signed_adjustment']);
        self::assertNull($result['actual_minor']);
        $this->expectException(InvalidArgumentException::class);
        $this->reader()->preview(new RecurrenceInput(new MinorAmount(-1, 'EUR', 2), RecurrenceFrequency::Weekly),
            '2024-01-01', new DateRange('2024-01-01', '2024-01-08'), InvalidMonthDayPolicy::Reject);
    }

    public function test_invalid_end_and_bounded_schedule_fail_closed(): void
    {
        $input = new RecurrenceInput(new MinorAmount(1, 'EUR', 2), RecurrenceFrequency::Weekly);
        try {
            $this->reader()->preview($input, '2024-01-01', new DateRange('2024-01-01', '2024-01-31'),
                InvalidMonthDayPolicy::Reject, '2023-12-31');
            self::fail('End before anchor accepted.');
        } catch (InvalidArgumentException) {
            self::assertTrue(true);
        }
        $this->expectException(InvalidArgumentException::class);
        $this->reader()->preview($input, '1800-01-01', new DateRange('1800-01-01', '2200-01-01'), InvalidMonthDayPolicy::Reject);
    }
}
