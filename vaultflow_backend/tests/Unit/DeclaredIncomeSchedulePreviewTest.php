<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Reconciliation\MinorAmount;
use App\Services\Accounting\DeclaredIncomeSchedulePreview;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DeclaredIncomeSchedulePreviewTest extends TestCase
{
    private function schedule(array $overrides = []): array
    {
        return array_replace([
            'source_ref' => 'source-a', 'revision_ref' => 'r1', 'payment_kind' => 'ordinary',
            'valid_from_month' => '2043-11', 'valid_until_month' => '2044-02',
            'payment_lag_months' => 1, 'competence_months' => range(1, 12),
            'due_day' => 19, 'expected_amount' => new MinorAmount(71, 'EUR', 2),
        ], $overrides);
    }

    public function test_validity_lag_revision_and_extra_pay_expand_into_separate_calendars(): void
    {
        $service = new DeclaredIncomeSchedulePreview();
        $schedules = [
            $this->schedule(),
            $this->schedule(['revision_ref' => 'r2', 'valid_from_month' => '2044-03',
                'valid_until_month' => '2044-04', 'expected_amount' => new MinorAmount(29, 'EUR', 2)]),
            $this->schedule(['source_ref' => 'source-b', 'valid_from_month' => '2044-01',
                'valid_until_month' => '2044-01', 'payment_lag_months' => 0,
                'expected_amount' => new MinorAmount(13, 'EUR', 2)]),
            $this->schedule(['payment_kind' => 'extra', 'valid_from_month' => '2044-01',
                'valid_until_month' => '2044-12', 'competence_months' => [12],
                'expected_amount' => new MinorAmount(17, 'EUR', 2)]),
        ];
        $result = $service->preview(2044, 'EUR', 2, $schedules);
        $calendar = $result['calendar'];
        self::assertCount(7, $calendar['occurrences']);
        self::assertSame('230', $calendar['annual']['competence']['declared_expected_minor']);
        self::assertSame('284', $calendar['annual']['payment']['declared_expected_minor']);
        self::assertSame('84', $calendar['months']['2044-01']['payment']['declared_expected_minor']);
        self::assertSame('29', $calendar['months']['2044-04']['payment']['declared_expected_minor']);
        self::assertSame('17', $calendar['months']['2044-12']['competence']['declared_expected_minor']);
        self::assertNull($calendar['months']['2044-12']['payment']['declared_expected_minor']);
        // Rows are sorted by source, competence, then kind.
        self::assertSame('2043-12', $calendar['occurrences'][0]['competence_month']);
        self::assertSame('2044-01-19', $calendar['occurrences'][0]['declared_due_date']);
        self::assertNull($calendar['annual']['payment']['observed_minor']);
        self::assertFalse($calendar['posting_authority']);
        self::assertSame($result, $service->preview(2044, 'EUR', 2, array_reverse($schedules)));
    }

    public function test_leap_due_date_zero_unknown_and_twelve_month_lag_remain_explicit(): void
    {
        $service = new DeclaredIncomeSchedulePreview();
        $result = $service->preview(2044, 'EUR', 2, [
            $this->schedule(['valid_from_month' => '2043-02', 'valid_until_month' => '2043-02',
                'payment_lag_months' => 12, 'due_day' => 29,
                'expected_amount' => new MinorAmount(0, 'EUR', 2)]),
            $this->schedule(['source_ref' => 'source-b', 'valid_from_month' => '2044-03',
                'valid_until_month' => '2044-03', 'payment_lag_months' => 0,
                'due_day' => null, 'expected_amount' => null]),
        ])['calendar'];
        self::assertSame('2044-02-29', $result['occurrences'][0]['declared_due_date']);
        self::assertSame('0', $result['months']['2044-02']['payment']['declared_expected_minor']);
        self::assertNull($result['months']['2044-02']['competence']['declared_expected_minor']);
        self::assertNull($result['months']['2044-03']['payment']['declared_expected_minor']);
        self::assertSame(1, $result['months']['2044-03']['payment']['unknown_amount_count']);
        self::assertNull($result['annual']['payment']['declared_expected_minor']);
        self::assertNull($service->preview(2044, 'EUR', 2, [])['calendar']['annual']['payment']['declared_expected_minor']);
    }

    public function test_invalid_schedule_or_ambiguous_revision_fails_closed(): void
    {
        $service = new DeclaredIncomeSchedulePreview();
        $base = $this->schedule();
        foreach ([
            [$base, $this->schedule(['revision_ref' => 'r2', 'valid_from_month' => '2044-02',
                'valid_until_month' => '2044-04'])],
            [$this->schedule(['valid_from_month' => '2044-03'])],
            [$this->schedule(['valid_from_month' => '2044-13'])],
            [$this->schedule(['payment_lag_months' => -1])],
            [$this->schedule(['payment_lag_months' => 13])],
            [$this->schedule(['competence_months' => [1, 1]])],
            [$this->schedule(['competence_months' => ['1']])],
            [$this->schedule(['competence_months' => []])],
            [$this->schedule(['due_day' => 30])],
            [$this->schedule(['due_day' => 0])],
            [$this->schedule(['expected_amount' => new MinorAmount(-1, 'EUR', 2)])],
            [$this->schedule(['expected_amount' => new MinorAmount(1, 'USD', 2)])],
            [$this->schedule(['expected_amount' => new MinorAmount(1, 'EUR', 3)])],
            array_fill(0, 101, $base),
            ['non_list' => $base],
        ] as $invalid) {
            try {
                $service->preview(2044, 'EUR', 2, $invalid);
                self::fail('Invalid schedule accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
        $this->expectException(InvalidArgumentException::class);
        $service->preview(9999, 'EUR', 2, [$this->schedule([
            'valid_from_month' => '9999-12', 'valid_until_month' => '9999-12',
        ])]);
    }

    public function test_expansion_cap_is_checked_before_returning_a_partial_calendar(): void
    {
        $service = new DeclaredIncomeSchedulePreview();
        $schedules = [];
        for ($i = 0; $i < 50; $i++) {
            $schedules[] = $this->schedule(['source_ref' => 'source-'.$i,
                'valid_from_month' => '2043-01', 'valid_until_month' => '2044-12',
                'payment_lag_months' => 12, 'due_day' => null]);
        }
        self::assertCount(1200, $service->preview(2044, 'EUR', 2, $schedules)['calendar']['occurrences']);
        $schedules[] = $this->schedule(['source_ref' => 'source-extra',
            'valid_from_month' => '2044-01', 'valid_until_month' => '2044-01',
            'payment_lag_months' => 0]);
        $this->expectException(InvalidArgumentException::class);
        $service->preview(2044, 'EUR', 2, $schedules);
    }
}
