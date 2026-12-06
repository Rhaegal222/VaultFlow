<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Accounting\RecurrenceInput;
use App\Data\Reconciliation\DateRange;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\InvalidMonthDayPolicy;
use App\Enums\RecurrenceFrequency;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** BR-08 untrusted plan preview only; not ownership, a reservation, or actual expense. */
final class VehicleCostPlanService
{
    public function __construct(private readonly RecurrencePlanPreview $recurrence) {}

    /** One explicit civil year, denomination, vehicle and set of proposed cost revisions. */
    public function preview(string $vehicleId, int $year, string $currency, int $scale, array $items,
        ?string $annualCapMinor = null): array
    {
        $this->uuid($vehicleId);
        if ($year < 1 || $year > 9999 || ! array_is_list($items) || count($items) > 50) {
            throw new InvalidArgumentException('Invalid vehicle plan scope.');
        }
        new MinorAmount(0, $currency, $scale);
        $cap = $annualCapMinor === null ? null : $this->minor($annualCapMinor);
        $range = new DateRange(sprintf('%04d-01-01', $year), sprintf('%04d-12-31', $year));
        $lines = [];
        $dated = $essential = $annualTwice = '0';
        foreach ($items as $item) {
            if (! is_array($item)) {
                throw new InvalidArgumentException('Invalid vehicle cost item.');
            }
            $keys = array_keys($item);
            sort($keys, SORT_STRING);
            if ($keys !== ['amount_minor', 'anchor', 'ends_on', 'essential', 'frequency', 'fund_id',
                'invalid_month_day_policy', 'item_id', 'kind', 'revision']
                || ! is_int($item['revision']) || $item['revision'] < 1 || ! is_bool($item['essential'])
                || ! in_array($item['kind'], ['tax', 'insurance', 'inspection', 'maintenance', 'custom'], true)
                || ! is_string($item['frequency']) || ! is_string($item['invalid_month_day_policy'])
                || ! is_string($item['anchor']) || ($item['ends_on'] !== null && ! is_string($item['ends_on']))) {
                throw new InvalidArgumentException('Invalid vehicle cost item.');
            }
            $id = $this->uuid($item['item_id']);
            if (isset($lines[$id])) {
                throw new InvalidArgumentException('Duplicate vehicle cost item.');
            }
            if ($item['fund_id'] !== null) {
                $this->uuid($item['fund_id']);
            }
            $frequency = RecurrenceFrequency::tryFrom($item['frequency']);
            $policy = InvalidMonthDayPolicy::tryFrom($item['invalid_month_day_policy']);
            if ($frequency === null || $policy === null) {
                throw new InvalidArgumentException('Invalid vehicle cost cadence.');
            }
            $amount = new MinorAmount($this->minor($item['amount_minor']), $currency, $scale);
            $plan = $this->recurrence->preview(new RecurrenceInput($amount, $frequency),
                $item['anchor'], $range, $policy, $item['ends_on']);
            $total = $plan['schedule']['planned_total_minor'];
            $dated = bcadd($dated, $total, 0);
            if ($item['essential']) {
                $essential = bcadd($essential, $total, 0);
            }
            // Existing BR-03 factors have denominators 1 or 2. Sum at a
            // common exact denominator, never round individual items.
            $annual = $plan['normalized_equivalents']['annual_minor'];
            if (! in_array($annual['denominator'], ['1', '2'], true)) {
                throw new InvalidArgumentException('Unsupported annual planning denominator.');
            }
            $annualTwice = bcadd($annualTwice, bcmul($annual['numerator'],
                $annual['denominator'] === '1' ? '2' : '1', 0), 0);
            $lines[$id] = ['item_id' => $id, 'revision' => $item['revision'], 'kind' => $item['kind'],
                'essential' => $item['essential'], 'declared_fund_id' => $item['fund_id'], 'plan' => $plan];
        }
        ksort($lines, SORT_STRING);

        return [
            'contract' => 'p3_vehicle_cost_plan_preview_v1', 'vehicle_id' => $vehicleId,
            'year' => $year, 'currency' => $currency, 'scale' => $scale,
            'items' => array_values($lines), 'dated_planned_minor' => $dated,
            'dated_essential_minor' => $essential,
            'normalized_annual_minor' => ['numerator' => $annualTwice, 'denominator' => '2'],
            'normalized_monthly_minor' => ['numerator' => $annualTwice, 'denominator' => '24'],
            'declared_cap_minor' => $annualCapMinor,
            'planned_minus_cap_minor' => $cap === null ? null : bcsub($dated, (string) $cap, 0),
            'actual_paid_minor' => null, 'actual_coverage_known' => false,
            'remaining_actual_budget_minor' => null, 'reserved_minor' => null,
            'ownership_verified' => false, 'posting_authority' => false, 'reservation_authority' => false,
        ];
    }

    private function uuid(mixed $value): string
    {
        if (! is_string($value) || ! Str::isUuid($value) || strtolower($value) !== $value) {
            throw new InvalidArgumentException('Invalid vehicle plan identity.');
        }

        return $value;
    }

    private function minor(mixed $value): int
    {
        $max = (string) PHP_INT_MAX;
        if (! is_string($value) || strlen($value) > strlen($max)
            || ! preg_match('/^(?:0|[1-9][0-9]*)$/D', $value)
            || (strlen($value) === strlen($max) && strcmp($value, $max) > 0)) {
            throw new InvalidArgumentException('Exact nonnegative minor-unit string required.');
        }

        return (int) $value;
    }
}
