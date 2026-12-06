<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Reconciliation\DateRange;
use App\Data\Reconciliation\MinorAmount;
use InvalidArgumentException;

/** BR-16 / LMF-09: pure expansion of explicitly declared monthly schedules. */
final class DeclaredIncomeSchedulePreview
{
    /** Validity is inclusive whole competence months; no partial-month proration or inferred extra pay. */
    public function preview(int $year, string $currency, int $scale, array $schedules): array
    {
        $denomination = new MinorAmount(0, $currency, $scale);
        if ($year < 1 || $year > 9999 || ! array_is_list($schedules) || count($schedules) > 100) {
            throw new InvalidArgumentException('Invalid income schedule scope.');
        }
        $first = ($year - 1) * 12;
        $last = $first + 11;
        $groups = [];
        $validated = [];
        foreach ($schedules as $row) {
            if (! is_array($row) || count($row) !== 9
                || ! is_string($row['source_ref'] ?? null) || ! is_string($row['revision_ref'] ?? null)
                || ! is_string($row['payment_kind'] ?? null) || ! is_string($row['valid_from_month'] ?? null)
                || ! is_string($row['valid_until_month'] ?? null) || ! is_int($row['payment_lag_months'] ?? null)
                || ! is_array($row['competence_months'] ?? null) || ! array_key_exists('due_day', $row)
                || ! array_key_exists('expected_amount', $row)) {
                throw new InvalidArgumentException('Invalid declared schedule shape.');
            }
            foreach (['source_ref', 'revision_ref', 'payment_kind'] as $field) {
                if (! preg_match('/^[A-Za-z0-9][A-Za-z0-9_.-]{0,63}$/D', $row[$field])) {
                    throw new InvalidArgumentException('Invalid declared schedule reference.');
                }
            }
            $from = $this->monthIndex($row['valid_from_month']);
            $until = $this->monthIndex($row['valid_until_month']);
            $lag = $row['payment_lag_months'];
            $mask = $row['competence_months'];
            $day = $row['due_day'];
            $amount = $row['expected_amount'];
            if ($from > $until || $lag < 0 || $lag > 12 || ! array_is_list($mask)
                || $mask === [] || count($mask) > 12
                || ($day !== null && (! is_int($day) || $day < 1 || $day > 31))
                || ($amount !== null && (! ($amount instanceof MinorAmount)
                    || ! $amount->compatibleWith($denomination) || $amount->minor < 0))) {
                throw new InvalidArgumentException('Invalid declared schedule scope or amount.');
            }
            $active = [];
            foreach ($mask as $month) {
                if (! is_int($month) || $month < 1 || $month > 12 || isset($active[$month])) {
                    throw new InvalidArgumentException('Invalid competence month mask.');
                }
                $active[$month] = true;
            }
            $key = $row['source_ref'].'|'.$row['payment_kind'];
            $groups[$key][] = [$from, $until];
            $validated[] = [$row, $from, $until, $active];
        }
        // Do not select or silently merge overlapping revisions, including outside the requested year.
        foreach ($groups as $ranges) {
            usort($ranges, static fn (array $a, array $b): int => $a[0] <=> $b[0]);
            $previousEnd = -1;
            foreach ($ranges as [$from, $until]) {
                if ($from <= $previousEnd) {
                    throw new InvalidArgumentException('Overlapping declared schedule revisions.');
                }
                $previousEnd = $until;
            }
        }
        $occurrences = [];
        foreach ($validated as [$row, $from, $until, $active]) {
            $lag = $row['payment_lag_months'];
            // Only competence months in the requested year or those whose payment falls in it.
            $lower = max($from, $first - $lag);
            $upper = min($until, $last);
            for ($index = $lower; $index <= $upper; $index++) {
                if (! isset($active[$index % 12 + 1])) {
                    continue;
                }
                $payment = $index + $lag;
                if (($index < $first || $index > $last) && ($payment < $first || $payment > $last)) {
                    continue;
                }
                $competenceMonth = $this->monthLabel($index);
                $paymentMonth = $this->monthLabel($payment);
                $due = $row['due_day'] === null ? null : $paymentMonth.sprintf('-%02d', $row['due_day']);
                if ($due !== null) {
                    // Reject impossible dates; neither clamp nor roll into another month.
                    DateRange::date($due);
                }
                if (count($occurrences) >= 1200) {
                    throw new InvalidArgumentException('Expanded income schedule exceeds supported range.');
                }
                $occurrences[] = [
                    'source_ref' => $row['source_ref'],
                    'revision_ref' => $row['revision_ref'],
                    'payment_kind' => $row['payment_kind'],
                    'competence_month' => $competenceMonth,
                    'payment_month' => $paymentMonth,
                    'due_date' => $due,
                    'expected_amount' => $row['expected_amount'],
                ];
            }
        }

        return [
            'contract' => 'p3_declared_income_schedule_preview_v1',
            'basis' => 'declared_whole_competence_months',
            'calendar' => (new DeclaredIncomeCalendarPreview())->preview($year, $currency, $scale, $occurrences),
        ];
    }

    private function monthIndex(string $month): int
    {
        DateRange::date($month.'-01');

        return ((int) substr($month, 0, 4) - 1) * 12 + (int) substr($month, 5, 2) - 1;
    }

    private function monthLabel(int $index): string
    {
        if ($index < 0 || $index >= 9999 * 12) {
            throw new InvalidArgumentException('Income schedule month exceeds supported calendar.');
        }

        return sprintf('%04d-%02d', intdiv($index, 12) + 1, $index % 12 + 1);
    }
}
