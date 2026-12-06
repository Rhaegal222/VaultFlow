<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Reconciliation\DateRange;
use App\Data\Reconciliation\MinorAmount;
use InvalidArgumentException;

/** BR-16 / LMF-09: declared occurrences only, never observed payroll or posting authority. */
final class DeclaredIncomeCalendarPreview
{
    /** A single denomination and explicit competence/payment months; no inferred salary schedule. */
    public function preview(int $year, string $currency, int $scale, array $occurrences): array
    {
        $denomination = new MinorAmount(0, $currency, $scale);
        if ($year < 1 || $year > 9999 || ! array_is_list($occurrences) || count($occurrences) > 1200) {
            throw new InvalidArgumentException('Invalid income calendar scope.');
        }
        $prefix = sprintf('%04d-', $year);
        $months = [];
        for ($month = 1; $month <= 12; $month++) {
            $months[$prefix.sprintf('%02d', $month)] = [
                'competence' => $this->emptyBucket(),
                'payment' => $this->emptyBucket(),
            ];
        }
        $seen = [];
        $rows = [];
        foreach ($occurrences as $row) {
            if (! is_array($row) || count($row) !== 7
                || ! is_string($row['source_ref'] ?? null) || ! is_string($row['revision_ref'] ?? null)
                || ! is_string($row['payment_kind'] ?? null) || ! is_string($row['competence_month'] ?? null)
                || ! is_string($row['payment_month'] ?? null)
                || ! array_key_exists('due_date', $row) || ! array_key_exists('expected_amount', $row)) {
                throw new InvalidArgumentException('Invalid declared occurrence.');
            }
            foreach (['source_ref', 'revision_ref', 'payment_kind'] as $field) {
                if (! preg_match('/^[A-Za-z0-9][A-Za-z0-9_.-]{0,63}$/D', $row[$field])) {
                    throw new InvalidArgumentException('Invalid declared occurrence reference.');
                }
            }
            $competence = $row['competence_month'];
            $payment = $row['payment_month'];
            DateRange::date($competence.'-01');
            DateRange::date($payment.'-01');
            $due = $row['due_date'];
            $amount = $row['expected_amount'];
            if ((! isset($months[$competence]) && ! isset($months[$payment]))
                || ($due !== null && (! is_string($due) || DateRange::date($due)->format('Y-m') !== $payment))
                || ($amount !== null && (! ($amount instanceof MinorAmount)
                    || ! $amount->compatibleWith($denomination) || $amount->minor < 0))) {
                throw new InvalidArgumentException('Invalid declared occurrence scope or amount.');
            }
            // Revision and expected payment month cannot manufacture another obligation.
            $key = $row['source_ref'].'|'.$competence.'|'.$row['payment_kind'];
            if (isset($seen[$key])) {
                throw new InvalidArgumentException('Duplicate declared income obligation.');
            }
            $seen[$key] = true;
            foreach (['competence' => $competence, 'payment' => $payment] as $basis => $month) {
                if (! isset($months[$month])) {
                    continue;
                }
                $bucket = &$months[$month][$basis];
                $bucket['declared_count']++;
                if ($amount === null) {
                    $bucket['unknown_amount_count']++;
                } else {
                    $bucket['known_declared_subtotal_minor'] = bcadd($bucket['known_declared_subtotal_minor'],
                        (string) $amount->minor, 0);
                }
                unset($bucket);
            }
            $rows[$key] = [
                'source_ref' => $row['source_ref'],
                'revision_ref' => $row['revision_ref'],
                'payment_kind' => $row['payment_kind'],
                'competence_month' => $competence,
                'payment_month' => $payment,
                'declared_due_date' => $due,
                'expected_minor' => $amount === null ? null : (string) $amount->minor,
                'observed_minor' => null,
                'reconciliation_status' => null,
                'overdue' => null,
            ];
        }
        $annual = ['competence' => $this->emptyBucket(), 'payment' => $this->emptyBucket()];
        foreach ($months as &$month) {
            foreach (['competence', 'payment'] as $basis) {
                $bucket = &$month[$basis];
                $annual[$basis]['declared_count'] += $bucket['declared_count'];
                $annual[$basis]['unknown_amount_count'] += $bucket['unknown_amount_count'];
                $annual[$basis]['known_declared_subtotal_minor'] = bcadd($annual[$basis]['known_declared_subtotal_minor'],
                    $bucket['known_declared_subtotal_minor'], 0);
                $this->finalize($bucket);
                unset($bucket);
            }
        }
        unset($month);
        foreach ($annual as &$bucket) {
            $this->finalize($bucket);
        }
        unset($bucket);
        ksort($rows, SORT_STRING);

        return [
            'contract' => 'p3_declared_income_calendar_preview_v1',
            'year' => $year,
            'currency' => $currency,
            'scale' => $scale,
            'occurrences' => array_values($rows),
            'months' => $months,
            'annual' => $annual,
            'schedule_coverage_verified' => false,
            'ownership_verified' => false,
            'posting_authority' => false,
        ];
    }

    private function emptyBucket(): array
    {
        return ['declared_count' => 0, 'unknown_amount_count' => 0, 'known_declared_subtotal_minor' => '0'];
    }

    private function finalize(array &$bucket): void
    {
        $bucket['declared_expected_minor'] = $bucket['declared_count'] > 0 && $bucket['unknown_amount_count'] === 0
            ? $bucket['known_declared_subtotal_minor'] : null;
        $bucket['observed_minor'] = null;
        $bucket['verified_expected_minor'] = null;
    }
}
