<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Accounting\RationalMinorAmount;
use App\Data\Reconciliation\DateRange;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\RecurrenceFrequency;
use InvalidArgumentException;

/** LMF-11: bounded candidate for one explicitly grouped merchant; not verified recurring expense evidence. */
final class DeclaredRecurringExpensePreview
{
    /** No implicit cadence, merchant merge, or cancellation authority. */
    public function preview(string $merchantRef, string $asOf, string $currency, int $scale,
        int $gapDays, int $gapToleranceDays, int $amountToleranceMinor, int $minimumOccurrences,
        array $occurrences, ?RecurrenceFrequency $planningFrequency = null): array
    {
        DateRange::date($asOf);
        $denomination = new MinorAmount(0, $currency, $scale);
        if (! preg_match('/^[A-Za-z0-9][A-Za-z0-9_.-]{0,63}$/D', $merchantRef)
            || $gapDays < 1 || $gapDays > 366 || $gapToleranceDays < 0 || $gapToleranceDays >= $gapDays
            || $amountToleranceMinor < 0 || $minimumOccurrences < 3 || $minimumOccurrences > 120
            || ! array_is_list($occurrences) || count($occurrences) > 120) {
            throw new InvalidArgumentException('Invalid recurring expense preview scope.');
        }
        $seen = [];
        $rows = [];
        foreach ($occurrences as $row) {
            if (! is_array($row) || count($row) !== 3 || ! is_string($row['evidence_ref'] ?? null)
                || ! is_string($row['booking_date'] ?? null) || ! (($row['amount'] ?? null) instanceof MinorAmount)
                || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9_.-]{0,63}$/D', $row['evidence_ref'])
                || isset($seen[$row['evidence_ref']])) {
                throw new InvalidArgumentException('Invalid or duplicate declared expense occurrence.');
            }
            DateRange::date($row['booking_date']);
            if ($row['booking_date'] > $asOf || ! $row['amount']->compatibleWith($denomination)
                || $row['amount']->minor <= 0) {
                throw new InvalidArgumentException('Invalid declared expense date or amount.');
            }
            $seen[$row['evidence_ref']] = true;
            $rows[] = $row;
        }
        usort($rows, static fn (array $a, array $b): int =>
            strcmp($a['booking_date'], $b['booking_date']) ?: strcmp($a['evidence_ref'], $b['evidence_ref']));
        $gaps = [];
        $sameDay = false;
        $gapMismatch = false;
        $sum = '0';
        $minimum = null;
        $maximum = null;
        foreach ($rows as $i => $row) {
            $minor = $row['amount']->minor;
            $minimum = $minimum === null ? $minor : min($minimum, $minor);
            $maximum = $maximum === null ? $minor : max($maximum, $minor);
            $sum = bcadd($sum, (string) $minor, 0);
            if ($i > 0) {
                $gap = (int) DateRange::date($rows[$i - 1]['booking_date'])
                    ->diff(DateRange::date($row['booking_date']))->format('%a');
                $gaps[] = $gap;
                $sameDay = $sameDay || $gap === 0;
                $gapMismatch = $gapMismatch || abs($gap - $gapDays) > $gapToleranceDays;
            }
        }
        // Positive same-denomination amounts ensure the spread fits the signed integer range.
        $spread = $minimum === null ? null : $maximum - $minimum;
        $amountMismatch = $spread !== null && $spread > $amountToleranceMinor;
        $status = match (true) {
            $sameDay => 'review_same_day',
            count($rows) < $minimumOccurrences => 'insufficient_occurrences',
            $gapMismatch || $amountMismatch => 'review_inconsistent_pattern',
            default => 'declared_pattern_candidate',
        };
        $candidate = $status === 'declared_pattern_candidate';

        // The declared planning frequency is a scenario input, not a frequency inferred from civil-day gaps.
        $planning = $candidate && $planningFrequency !== null
            ? (new RecurrenceNormalizer())->normalizeRational(
                new RationalMinorAmount($sum, count($rows), $currency, $scale), $planningFrequency)
            : null;

        return [
            'contract' => 'p3_declared_recurring_expense_preview_v1',
            'merchant_ref' => $merchantRef,
            'as_of' => $asOf,
            'currency' => $currency,
            'scale' => $scale,
            'status' => $status,
            'occurrences' => array_map(static fn (array $row): array => [
                'evidence_ref' => $row['evidence_ref'],
                'booking_date' => $row['booking_date'],
                'declared_minor' => (string) $row['amount']->minor,
            ], $rows),
            'gap_days' => $gaps,
            'declared_amount_spread_minor' => $spread === null ? null : (string) $spread,
            'candidate_mean_minor' => $candidate ? ['numerator' => $sum, 'denominator' => count($rows)] : null,
            'verified_recurring_expense' => null,
            'declared_planning_frequency' => $planningFrequency?->value,
            'candidate_monthly_planning_minor' => $planning === null ? null : [
                'numerator' => $planning['monthly']->numerator, 'denominator' => $planning['monthly']->denominator,
            ],
            'candidate_annual_planning_minor' => $planning === null ? null : [
                'numerator' => $planning['annual']->numerator, 'denominator' => $planning['annual']->denominator,
            ],
            'annual_equivalent_minor' => null,
            'possibly_ceased' => null,
            'installment' => null,
            'coverage_verified' => false,
            'ownership_verified' => false,
            'posting_authority' => false,
        ];
    }
}
