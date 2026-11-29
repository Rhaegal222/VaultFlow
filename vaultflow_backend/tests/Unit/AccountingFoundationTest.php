<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Reconciliation\DateRange;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\InvalidMonthDayPolicy;
use App\Enums\RecurrenceFrequency;
use App\Services\Accounting\CalendarSchedule;
use App\Services\Accounting\LedgerDelta;
use App\Services\Accounting\RecurrenceNormalizer;
use InvalidArgumentException;
use OverflowException;
use PHPUnit\Framework\TestCase;
use ValueError;

final class AccountingFoundationTest extends TestCase
{
    public function test_all_seven_planning_frequencies(): void
    {
        $expected = [52000, 26000, 12000, 4000, 2000, 1000, 500];
        foreach (RecurrenceFrequency::cases() as $index => $frequency) {
            $result = (new RecurrenceNormalizer())->normalize(new MinorAmount(12000, 'EUR', 2), $frequency);
            self::assertSame($expected[$index], $result['monthly']->roundHalfEvenEstimate()->minor);
            self::assertSame($expected[$index] * 12, $result['annual']->roundHalfEvenEstimate()->minor);
        }
    }

    public function test_fractional_planning_values_are_exact_and_round_explicitly(): void
    {
        $service = new RecurrenceNormalizer();
        $result = $service->normalize(new MinorAmount(1, 'JPY', 0), RecurrenceFrequency::Annual);
        self::assertSame('1', $result['monthly']->numerator);
        self::assertSame(12, $result['monthly']->denominator);
        self::assertSame(0, $result['monthly']->roundHalfEvenEstimate()->minor);
        foreach ([6 => 0, 18 => 2, -18 => -2, -6 => 0] as $input => $rounded) {
            $result = $service->normalize(new MinorAmount($input, 'JPY', 0), RecurrenceFrequency::Annual, true);
            self::assertSame($rounded, $result['monthly']->roundHalfEvenEstimate()->minor);
        }
    }

    public function test_negative_recurrence_requires_explicit_adjustment(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new RecurrenceNormalizer())->normalize(new MinorAmount(-3, 'EUR', 2), RecurrenceFrequency::Monthly);
    }

    public function test_unknown_frequency_is_rejected(): void
    {
        $this->expectException(ValueError::class);
        RecurrenceFrequency::from('unrecognized');
    }

    public function test_month_end_schedule_is_anchored_and_policy_is_explicit(): void
    {
        $schedule = new CalendarSchedule();
        $range = new DateRange('2027-01-01', '2027-04-30');
        self::assertSame(['2027-01-31', '2027-02-28', '2027-03-31', '2027-04-30'], $schedule->dates('2027-01-31', RecurrenceFrequency::Monthly, $range, InvalidMonthDayPolicy::Clamp));
        self::assertSame(['2027-01-31', '2027-03-31'], $schedule->dates('2027-01-31', RecurrenceFrequency::Monthly, $range, InvalidMonthDayPolicy::Skip));
        $this->expectException(InvalidArgumentException::class);
        $schedule->dates('2027-01-31', RecurrenceFrequency::Monthly, $range, InvalidMonthDayPolicy::Reject);
    }

    public function test_calendar_rollover_leap_and_end_date(): void
    {
        $schedule = new CalendarSchedule();
        self::assertSame(['2028-02-29', '2030-02-28', '2032-02-29'], $schedule->dates('2028-02-29', RecurrenceFrequency::Biennial, new DateRange('2028-01-01', '2033-12-31'), InvalidMonthDayPolicy::Clamp));
        self::assertSame(['2027-12-28', '2028-01-11'], $schedule->dates('2027-12-28', RecurrenceFrequency::Biweekly, new DateRange('2027-12-01', '2028-02-01'), InvalidMonthDayPolicy::Reject, '2028-01-12'));
        self::assertCount(5, $schedule->dates('2027-01-01', RecurrenceFrequency::Weekly, new DateRange('2027-01-01', '2027-01-31'), InvalidMonthDayPolicy::Reject));
    }

    public function test_transfer_conservation_set_and_reversal(): void
    {
        $ledger = new LedgerDelta();
        $source = new MinorAmount(900, 'EUR', 2);
        $destination = new MinorAmount(125, 'EUR', 2);
        $amount = new MinorAmount(275, 'EUR', 2);
        $legs = $ledger->transfer('source', 'destination', $source, $destination, $amount);
        $afterSource = $ledger->apply($source, $legs['outflow']);
        $afterDestination = $ledger->apply($destination, $legs['inflow']);
        self::assertSame(1025, $afterSource->minor + $afterDestination->minor);
        self::assertSame(625, $afterSource->minor);
        self::assertSame(400, $afterDestination->minor);
        self::assertEquals($source, $ledger->apply($afterSource, $ledger->reverse($legs['outflow'])));
        $delta = $ledger->set($source, new MinorAmount(17, 'EUR', 2));
        self::assertSame(-883, $delta->minor);
        self::assertSame(17, $ledger->apply($source, $delta)->minor);
        self::assertSame(275, $ledger->deposit($amount)->minor);
        self::assertSame(-275, $ledger->withdrawal($amount)->minor);
    }

    public function test_same_account_transfer_is_rejected(): void
    {
        $amount = new MinorAmount(1, 'EUR', 2);
        $this->expectException(InvalidArgumentException::class);
        (new LedgerDelta())->transfer('same', 'same', $amount, $amount, $amount);
    }

    public function test_incompatible_scale_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new LedgerDelta())->apply(new MinorAmount(1, 'EUR', 2), new MinorAmount(1, 'EUR', 3));
    }

    public function test_set_overflow_is_rejected_before_conversion(): void
    {
        $this->expectException(OverflowException::class);
        (new LedgerDelta())->set(new MinorAmount(-PHP_INT_MAX, 'EUR', 2), new MinorAmount(PHP_INT_MAX, 'EUR', 2));
    }

    public function test_transfer_overflow_is_rejected_before_returning_deltas(): void
    {
        $this->expectException(OverflowException::class);
        $one = new MinorAmount(1, 'EUR', 2);
        (new LedgerDelta())->transfer('a', 'b', $one, new MinorAmount(PHP_INT_MAX, 'EUR', 2), $one);
    }
}
