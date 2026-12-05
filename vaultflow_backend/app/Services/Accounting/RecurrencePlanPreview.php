<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Accounting\RationalMinorAmount;
use App\Data\Accounting\RecurrenceInput;
use App\Data\Reconciliation\DateRange;
use App\Enums\InvalidMonthDayPolicy;

/** BR-03: combine separate planning and dated schedule kernels without treating either as actual cash. */
final class RecurrencePlanPreview
{
    public function __construct(
        private readonly RecurrenceNormalizer $normalizer,
        private readonly CalendarSchedule $calendar,
    ) {}

    public function preview(RecurrenceInput $input, string $anchor, DateRange $range,
        InvalidMonthDayPolicy $policy, ?string $endsOn = null): array
    {
        $equivalents = $this->normalizer->normalize($input->amount, $input->frequency, $input->signedAdjustment);
        $dates = $this->calendar->dates($anchor, $input->frequency, $range, $policy, $endsOn);
        $minor = (string) $input->amount->minor;
        $occurrences = array_map(static fn (string $date): array => ['due_on' => $date, 'planned_minor' => $minor], $dates);

        return [
            'contract' => 'p3_recurrence_plan_preview',
            'contract_version' => 1,
            'basis' => 'explicit_plan_assumption',
            'currency' => $input->amount->currency,
            'scale' => $input->amount->scale,
            'amount_per_occurrence_minor' => $minor,
            'frequency' => $input->frequency->value,
            'signed_adjustment' => $input->signedAdjustment,
            'schedule' => [
                'anchor' => $anchor,
                'ends_on' => $endsOn,
                'invalid_month_day_policy' => $policy->value,
                'period' => ['start' => $range->start, 'end' => $range->end],
                'date_semantics' => 'civil_date',
                'occurrences' => $occurrences,
                'occurrence_count' => count($occurrences),
                'planned_total_minor' => bcmul($minor, (string) count($occurrences), 0),
            ],
            'normalized_equivalents' => [
                'monthly_minor' => $this->ratio($equivalents['monthly']),
                'annual_minor' => $this->ratio($equivalents['annual']),
                'basis' => 'fixed_annual_planning_factors',
            ],
            'actual_minor' => null,
            'actual_coverage_known' => false,
            'posting_authority' => false,
        ];
    }

    private function ratio(RationalMinorAmount $amount): array
    {
        return ['numerator' => $amount->numerator, 'denominator' => (string) $amount->denominator];
    }
}
