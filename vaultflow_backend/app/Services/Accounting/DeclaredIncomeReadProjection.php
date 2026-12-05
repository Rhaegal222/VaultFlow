<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Reconciliation\DateRange;

/** M1/C10: read-only projection of declared schedules, not an API or a verified actuals adapter. */
final class DeclaredIncomeReadProjection
{
    /** No caller-supplied actuals or authority flags; the calendar producer validates all schedules. */
    public function preview(string $month, string $currency, int $scale, array $schedules): array
    {
        DateRange::date($month.'-01');
        $year = (int) substr($month, 0, 4);
        $calendar = (new DeclaredIncomeSchedulePreview())->preview($year, $currency, $scale, $schedules)['calendar'];
        $series = [];
        foreach ($calendar['months'] as $period => $bucket) {
            $series[] = [
                'month' => $period,
                'competence' => $this->project($bucket['competence'], $currency, $scale),
                'payment' => $this->project($bucket['payment'], $currency, $scale),
            ];
        }
        $items = array_values(array_filter($calendar['occurrences'], static fn (array $row): bool =>
            $row['competence_month'] === $month || $row['payment_month'] === $month));

        return [
            'contract' => 'p3_declared_income_read_projection_v1',
            'basis' => 'declared_schedule_only',
            'month' => $month,
            'currency' => $currency,
            'scale' => $scale,
            'selected' => [
                'competence' => $this->project($calendar['months'][$month]['competence'], $currency, $scale),
                'payment' => $this->project($calendar['months'][$month]['payment'], $currency, $scale),
            ],
            'annual' => [
                'competence' => $this->project($calendar['annual']['competence'], $currency, $scale),
                'payment' => $this->project($calendar['annual']['payment'], $currency, $scale),
            ],
            'series' => $series,
            'selected_occurrences' => $items,
            'actual_income' => null,
            'actual_net_expense' => null,
            'actual_savings' => null,
            'actual_coverage' => 'unknown',
            'net_worth' => null,
            'comparison' => null,
            'observed_at' => null,
            'schedule_coverage_verified' => false,
            'ownership_verified' => false,
            'posting_authority' => false,
        ];
    }

    private function project(array $bucket, string $currency, int $scale): array
    {
        $count = $bucket['declared_count'];
        $unknown = $bucket['unknown_amount_count'];
        $status = match (true) {
            $count === 0 => 'no_declared_occurrences',
            $unknown === $count => 'unknown',
            $unknown > 0 => 'partial',
            default => 'declared',
        };

        return [
            'status' => $status,
            'declared_count' => $count,
            'unknown_amount_count' => $unknown,
            'expected' => $this->money($bucket['declared_expected_minor'], $currency, $scale),
            'known_declared_subtotal' => $this->money($count > $unknown ? $bucket['known_declared_subtotal_minor'] : null, $currency, $scale),
            'observed' => null,
            'verified_expected' => null,
        ];
    }

    private function money(?string $minor, string $currency, int $scale): ?array
    {
        return $minor === null ? null : ['minorUnits' => $minor, 'currency' => $currency, 'scale' => $scale];
    }
}
