<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Reconciliation\DateRange;
use App\Data\Reconciliation\MinorAmount;
use InvalidArgumentException;

/** CON-21 / LMF-12: declared simple gross accrual, not a realized credit or settlement. */
final class DeclaredInterestAccrualPreview
{
    /** Explicit actual-day, start-inclusive/end-exclusive scenario with a fixed supplied denominator. */
    public function preview(string $start, string $end, string $currency, int $scale,
        int $dayCountDenominator, array $intervals): array
    {
        $from = DateRange::date($start);
        $until = DateRange::date($end);
        new MinorAmount(0, $currency, $scale);
        if ($from >= $until || (int) $from->diff($until)->format('%a') > 3660
            || $dayCountDenominator < 1 || $dayCountDenominator > 366
            || ! array_is_list($intervals) || $intervals === [] || count($intervals) > 366) {
            throw new InvalidArgumentException('Invalid declared accrual scope.');
        }
        // Fixed decimal denominator preserves every supplied rate digit (up to 18).
        $numerator = '0';
        $cursor = $start;
        $coveredDays = 0;
        foreach ($intervals as $interval) {
            if (! is_array($interval) || count($interval) !== 4
                || ! is_string($interval['start'] ?? null) || ! is_string($interval['end'] ?? null)
                || ! (($interval['balance'] ?? null) instanceof MinorAmount)
                || ! is_string($interval['annual_decimal_rate'] ?? null)) {
                throw new InvalidArgumentException('Invalid declared accrual interval.');
            }
            $left = DateRange::date($interval['start']);
            $right = DateRange::date($interval['end']);
            $balance = $interval['balance'];
            $rate = $interval['annual_decimal_rate'];
            if ($interval['start'] !== $cursor || $left >= $right || $right > $until
                || $balance->currency !== $currency || $balance->scale !== $scale || $balance->minor < 0
                || ! preg_match('/^(?:0|[1-9][0-9]{0,8})(?:\.[0-9]{1,18})?$/D', $rate)) {
                throw new InvalidArgumentException('Invalid declared accrual coverage or component.');
            }
            $days = (int) $left->diff($right)->format('%a');
            $coveredDays += $days;
            if ($coveredDays > 3660) {
                throw new InvalidArgumentException('Declared accrual preview exceeds supported range.');
            }
            $rateNumerator = bcmul($rate, '1000000000000000000', 0);
            $numerator = bcadd($numerator, bcmul(bcmul((string) $balance->minor, $rateNumerator, 0), (string) $days, 0), 0);
            $cursor = $interval['end'];
        }
        $complete = $cursor === $end;

        return [
            'contract' => 'p3_declared_interest_accrual_preview_v1',
            'basis' => 'declared_simple_noncompounding_actual_days',
            'start_inclusive' => $start,
            'end_exclusive' => $end,
            'currency' => $currency,
            'scale' => $scale,
            'day_count_denominator' => $dayCountDenominator,
            'covered_days' => $coveredDays,
            'declared_coverage_complete' => $complete,
            'gross_estimate_minor' => $complete ? [
                'numerator' => $numerator,
                'denominator' => bcmul((string) $dayCountDenominator, '1000000000000000000', 0),
            ] : null,
            'net_estimate_minor' => null,
            'realized_interest_minor' => null,
            'ownership_verified' => false,
            'posting_authority' => false,
        ];
    }
}
