<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Accounting\CalendarSchedule;
use App\Services\Accounting\RecurrenceNormalizer;
use App\Services\Accounting\RecurrencePlanPreview;
use App\Services\Accounting\VehicleCostPlanService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class VehicleCostPlanServiceTest extends TestCase
{
    private const VEHICLE = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
    private const FIRST = 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb';
    private const SECOND = 'cccccccc-cccc-4ccc-8ccc-cccccccccccc';

    private function service(): VehicleCostPlanService
    {
        return new VehicleCostPlanService(new RecurrencePlanPreview(new RecurrenceNormalizer(), new CalendarSchedule()));
    }

    private function item(array $changes = []): array
    {
        return array_replace(['item_id' => self::FIRST, 'revision' => 1, 'kind' => 'insurance',
            'amount_minor' => '83', 'anchor' => '2024-12-31', 'ends_on' => null, 'essential' => true,
            'frequency' => 'annual', 'fund_id' => null, 'invalid_month_day_policy' => 'clamp'], $changes);
    }

    public function test_annual_and_biennial_exact_plan_is_separate_from_actual_and_reservation(): void
    {
        $insurance = $this->item();
        $inspection = $this->item(['item_id' => self::SECOND, 'kind' => 'inspection',
            'amount_minor' => '25', 'frequency' => 'biennial', 'essential' => false,
            'fund_id' => 'dddddddd-dddd-4ddd-8ddd-dddddddddddd']);
        $service = $this->service();
        $plan = $service->preview(self::VEHICLE, 2024, 'EUR', 2, [$inspection, $insurance], '108');
        self::assertSame($plan, $service->preview(self::VEHICLE, 2024, 'EUR', 2, [$insurance, $inspection], '108'));
        self::assertSame([self::FIRST, self::SECOND], array_column($plan['items'], 'item_id'));
        self::assertSame('108', $plan['dated_planned_minor']);
        self::assertSame('83', $plan['dated_essential_minor']);
        self::assertSame(['numerator' => '191', 'denominator' => '2'], $plan['normalized_annual_minor']);
        self::assertSame(['numerator' => '191', 'denominator' => '24'], $plan['normalized_monthly_minor']);
        self::assertSame('0', $plan['planned_minus_cap_minor']);
        self::assertNull($plan['actual_paid_minor']);
        self::assertNull($plan['remaining_actual_budget_minor']);
        self::assertNull($plan['reserved_minor']);
        self::assertFalse($plan['ownership_verified']);
        self::assertFalse($plan['posting_authority']);
        self::assertFalse($plan['reservation_authority']);
        self::assertFalse($plan['actual_coverage_known']);
        $next = $service->preview(self::VEHICLE, 2025, 'EUR', 2, [$insurance, $inspection], '82');
        self::assertSame('83', $next['dated_planned_minor']);
        self::assertSame('1', $next['planned_minus_cap_minor']);
        self::assertSame([], $next['items'][1]['plan']['schedule']['occurrences']);
        self::assertSame($plan['normalized_annual_minor'], $next['normalized_annual_minor']);
    }

    public function test_duplicate_and_invalid_item_or_fractional_minor_input_are_rejected(): void
    {
        $service = $this->service();
        foreach ([
            [$this->item(), $this->item(['revision' => 2])],
            [$this->item(['amount_minor' => '0.5'])],
            [$this->item(['amount_minor' => 83])],
            [$this->item(['amount_minor' => 83.0])],
            [$this->item(['amount_minor' => '-1'])],
            [$this->item(['essential' => 1])],
            [$this->item(['revision' => 0])],
            [$this->item(['kind' => 'unsupported'])],
            [$this->item(['fund_id' => 'invalid'])],
            [$this->item(['actual_paid_minor' => '83'])],
        ] as $items) {
            try {
                $service->preview(self::VEHICLE, 2024, 'EUR', 2, $items);
                self::fail('Invalid vehicle plan accepted.');
            } catch (InvalidArgumentException) {
                self::assertTrue(true);
            }
        }
        $this->expectException(InvalidArgumentException::class);
        $service->preview(self::VEHICLE, 2024, 'EUR', 2, [], '0.1');
    }

    public function test_empty_and_large_exact_plans_never_infer_paid_amounts(): void
    {
        $service = $this->service();
        $empty = $service->preview(self::VEHICLE, 2024, 'JPY', 0, []);
        self::assertSame('0', $empty['dated_planned_minor']);
        self::assertNull($empty['actual_paid_minor']);
        self::assertNull($empty['planned_minus_cap_minor']);
        $large = $service->preview(self::VEHICLE, 2024, 'EUR', 2, [
            $this->item(['amount_minor' => (string) PHP_INT_MAX]),
            $this->item(['item_id' => self::SECOND, 'amount_minor' => (string) PHP_INT_MAX]),
        ]);
        self::assertSame('18446744073709551614', $large['dated_planned_minor']);
        self::assertSame(['numerator' => '36893488147419103228', 'denominator' => '2'], $large['normalized_annual_minor']);
        self::assertSame($large, json_decode(json_encode($large, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR));
    }
}
