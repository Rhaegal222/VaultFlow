<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Accounting\RationalMinorAmount;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\RecurrenceFrequency;
use App\Services\Accounting\DeclaredRecurringExpensePreview;
use App\Services\Accounting\RecurrenceNormalizer;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DeclaredRecurringExpensePreviewTest extends TestCase
{
    private function row(string $id, string $date, int $minor, string $currency = 'EUR', int $scale = 2): array
    {
        return ['evidence_ref' => $id, 'booking_date' => $date, 'amount' => new MinorAmount($minor, $currency, $scale)];
    }

    private function preview(array $rows, int $gap = 30, int $dateTolerance = 2, int $amountTolerance = 2, int $min = 3): array
    {
        return (new DeclaredRecurringExpensePreview())->preview('merchant-a', '2044-12-31', 'EUR', 2,
            $gap, $dateTolerance, $amountTolerance, $min, $rows);
    }

    public function test_exact_tolerance_boundary_and_order_independence_preserve_distinct_evidence(): void
    {
        $rows = [$this->row('a', '2044-01-01', 71), $this->row('b', '2044-01-29', 73),
            $this->row('c', '2044-03-01', 71)];
        $result = $this->preview($rows);
        self::assertSame('declared_pattern_candidate', $result['status']);
        self::assertSame([28, 32], $result['gap_days']);
        self::assertSame('2', $result['declared_amount_spread_minor']);
        self::assertSame(['numerator' => '215', 'denominator' => 3], $result['candidate_mean_minor']);
        self::assertSame($result, $this->preview(array_reverse($rows)));
        self::assertSame(['a', 'b', 'c'], array_column($result['occurrences'], 'evidence_ref'));
        self::assertNull($result['verified_recurring_expense']);
        self::assertNull($result['annual_equivalent_minor']);
        self::assertNull($result['possibly_ceased']);
        self::assertNull($result['installment']);
        self::assertFalse($result['coverage_verified']);
        self::assertFalse($result['ownership_verified']);
        self::assertFalse($result['posting_authority']);
        self::assertSame('review_inconsistent_pattern', $this->preview($rows, 30, 1)['status']);
        self::assertSame('review_inconsistent_pattern', $this->preview($rows, 30, 2, 1)['status']);
    }

    public function test_sparse_and_same_day_rows_never_infer_recurring_or_cancelled_state(): void
    {
        $first = $this->row('a', '2044-01-01', 17);
        $same = $this->row('b', '2044-01-01', 17);
        $next = $this->row('c', '2044-01-31', 17);
        $review = $this->preview([$first, $same, $next]);
        self::assertSame('review_same_day', $review['status']);
        self::assertCount(3, $review['occurrences']);
        self::assertNull($review['candidate_mean_minor']);
        self::assertNull($review['possibly_ceased']);
        self::assertSame('insufficient_occurrences', $this->preview([$first, $next])['status']);
        self::assertSame('insufficient_occurrences', $this->preview([])['status']);
        self::assertNull($this->preview([])['declared_amount_spread_minor']);
    }

    public function test_large_amount_mean_is_exact_and_invalid_inputs_fail_closed(): void
    {
        $rows = [$this->row('a', '2044-01-01', PHP_INT_MAX), $this->row('b', '2044-01-31', PHP_INT_MAX),
            $this->row('c', '2044-03-01', PHP_INT_MAX)];
        self::assertSame(['numerator' => '27670116110564327421', 'denominator' => 3],
            $this->preview($rows)['candidate_mean_minor']);
        foreach ([
            [$rows[0], $rows[0]],
            [$this->row('a', '2044-02-30', 1)],
            [$this->row('a', '2045-01-01', 1)],
            [$this->row('a', '2044-01-01', 0)],
            [$this->row('a', '2044-01-01', -1)],
            [$this->row('a', '2044-01-01', 1, 'USD')],
            [$this->row('a', '2044-01-01', 1, 'EUR', 3)],
            array_fill(0, 121, $rows[0]),
            ['not_list' => $rows[0]],
        ] as $invalid) {
            try {
                $this->preview($invalid);
                self::fail('Invalid occurrence accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
        foreach ([[0, 0, 0, 3], [30, 30, 0, 3], [30, 2, -1, 3], [30, 2, 1, 2]] as $policy) {
            try {
                $this->preview($rows, ...$policy);
                self::fail('Invalid policy accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('Invalid recurring expense preview scope.', $exception->getMessage());
            }
        }
    }

    public function test_declared_frequency_annualizes_unrounded_mean_without_authority(): void
    {
        $service = new DeclaredRecurringExpensePreview();
        $rows = [$this->row('a', '2044-01-01', 71), $this->row('b', '2044-01-29', 73),
            $this->row('c', '2044-03-01', 71)];
        foreach ([
            [RecurrenceFrequency::Weekly, '11180', 3],
            [RecurrenceFrequency::Biweekly, '5590', 3],
            [RecurrenceFrequency::Monthly, '2580', 3],
            [RecurrenceFrequency::Quarterly, '860', 3],
            [RecurrenceFrequency::Semiannual, '430', 3],
            [RecurrenceFrequency::Annual, '215', 3],
            [RecurrenceFrequency::Biennial, '215', 6],
        ] as [$frequency, $numerator, $denominator]) {
            $result = $service->preview('merchant-a', '2044-12-31', 'EUR', 2, 30, 2, 2, 3, $rows, $frequency);
            self::assertSame($frequency->value, $result['declared_planning_frequency']);
            self::assertSame(['numerator' => $numerator, 'denominator' => $denominator], $result['candidate_annual_planning_minor']);
            self::assertSame(['numerator' => $numerator, 'denominator' => $denominator * 12], $result['candidate_monthly_planning_minor']);
            self::assertNull($result['annual_equivalent_minor']);
            self::assertNull($result['possibly_ceased']);
            self::assertFalse($result['posting_authority']);
        }
        $sparse = $service->preview('merchant-a', '2044-12-31', 'EUR', 2, 30, 2, 2, 3, [$rows[0]], RecurrenceFrequency::Monthly);
        self::assertNull($sparse['candidate_annual_planning_minor']);
        self::assertNull($this->preview($rows)['candidate_annual_planning_minor']);
    }

    public function test_rational_normalizer_large_values_and_denominator_bounds(): void
    {
        $normalizer = new RecurrenceNormalizer();
        $amount = new RationalMinorAmount('27670116110564327421', 3, 'EUR', 2);
        $annual = $normalizer->normalizeRational($amount, RecurrenceFrequency::Weekly)['annual'];
        self::assertSame('1438846037749345025892', $annual->numerator);
        self::assertSame(3, $annual->denominator);
        $negative = new RationalMinorAmount('-7', 3, 'EUR', 2);
        self::assertSame('-84', $normalizer->normalizeRational($negative, RecurrenceFrequency::Monthly, true)['annual']->numerator);
        foreach ([
            $negative,
            new RationalMinorAmount('1', intdiv(PHP_INT_MAX, 12) + 1, 'EUR', 2),
        ] as $invalid) {
            try {
                $normalizer->normalizeRational($invalid, RecurrenceFrequency::Monthly);
                self::fail('Invalid rational recurrence accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
    }
}
