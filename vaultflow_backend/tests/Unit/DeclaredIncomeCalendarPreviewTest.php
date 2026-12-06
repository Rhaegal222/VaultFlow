<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Reconciliation\MinorAmount;
use App\Services\Accounting\DeclaredIncomeCalendarPreview;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DeclaredIncomeCalendarPreviewTest extends TestCase
{
    private function row(string $source, string $kind, string $competence, string $payment,
        ?MinorAmount $amount, ?string $due = null): array
    {
        return [
            'source_ref' => $source, 'revision_ref' => 'rev-1', 'payment_kind' => $kind,
            'competence_month' => $competence, 'payment_month' => $payment,
            'due_date' => $due, 'expected_amount' => $amount,
        ];
    }

    public function test_competence_and_payment_years_remain_separate_with_multiple_sources_and_extras(): void
    {
        $service = new DeclaredIncomeCalendarPreview();
        $rows = [
            $this->row('source-a', 'ordinary', '2043-12', '2044-01', new MinorAmount(71, 'EUR', 2), '2044-01-19'),
            $this->row('source-b', 'ordinary', '2044-01', '2044-01', new MinorAmount(23, 'EUR', 2)),
            $this->row('source-b', 'extra', '2044-01', '2044-02', new MinorAmount(17, 'EUR', 2)),
            $this->row('source-a', 'ordinary', '2044-12', '2045-01', new MinorAmount(59, 'EUR', 2)),
        ];
        $result = $service->preview(2044, 'EUR', 2, $rows);
        self::assertCount(12, $result['months']);
        self::assertSame('40', $result['months']['2044-01']['competence']['declared_expected_minor']);
        self::assertSame('94', $result['months']['2044-01']['payment']['declared_expected_minor']);
        self::assertSame('17', $result['months']['2044-02']['payment']['declared_expected_minor']);
        self::assertSame('99', $result['annual']['competence']['declared_expected_minor']);
        self::assertSame('111', $result['annual']['payment']['declared_expected_minor']);
        self::assertSame(3, $result['annual']['competence']['declared_count']);
        self::assertSame(3, $result['annual']['payment']['declared_count']);
        self::assertSame($result, $service->preview(2044, 'EUR', 2, array_reverse($rows)));
        self::assertNull($result['occurrences'][0]['observed_minor']);
        self::assertNull($result['occurrences'][0]['overdue']);
        self::assertFalse($result['schedule_coverage_verified']);
        self::assertFalse($result['ownership_verified']);
        self::assertFalse($result['posting_authority']);
    }

    public function test_zero_unknown_empty_and_large_exact_subtotals_are_distinct(): void
    {
        $service = new DeclaredIncomeCalendarPreview();
        $result = $service->preview(2044, 'EUR', 2, [
            $this->row('a', 'ordinary', '2044-01', '2044-01', new MinorAmount(0, 'EUR', 2)),
            $this->row('a', 'ordinary', '2044-02', '2044-02', null),
            $this->row('a', 'ordinary', '2044-03', '2044-03', new MinorAmount(PHP_INT_MAX, 'EUR', 2)),
            $this->row('b', 'ordinary', '2044-03', '2044-03', new MinorAmount(PHP_INT_MAX, 'EUR', 2)),
        ]);
        self::assertSame('0', $result['months']['2044-01']['payment']['declared_expected_minor']);
        self::assertNull($result['months']['2044-02']['payment']['declared_expected_minor']);
        self::assertSame(1, $result['months']['2044-02']['payment']['unknown_amount_count']);
        self::assertNull($result['months']['2044-04']['payment']['declared_expected_minor']);
        self::assertSame(0, $result['months']['2044-04']['payment']['declared_count']);
        self::assertSame('18446744073709551614', $result['months']['2044-03']['payment']['declared_expected_minor']);
        self::assertSame('18446744073709551614', $result['annual']['payment']['known_declared_subtotal_minor']);
        self::assertNull($result['annual']['payment']['declared_expected_minor']);
        self::assertNull($result['annual']['payment']['verified_expected_minor']);
        self::assertNull($result['annual']['payment']['observed_minor']);
        self::assertNull($service->preview(2044, 'EUR', 2, [])['annual']['payment']['declared_expected_minor']);
    }

    public function test_invalid_scope_duplicates_and_amounts_fail_closed(): void
    {
        $service = new DeclaredIncomeCalendarPreview();
        $row = $this->row('a', 'ordinary', '2044-02', '2044-02', new MinorAmount(1, 'EUR', 2), '2044-02-29');
        $changed = static fn (array $fields): array => array_replace($row, $fields);
        foreach ([
            [$row, $changed(['revision_ref' => 'rev-2', 'payment_month' => '2044-03', 'due_date' => null])],
            [$changed(['competence_month' => '2044-13'])],
            [$changed(['due_date' => '2044-03-01'])],
            [$changed(['due_date' => '2044-02-30'])],
            [$changed(['expected_amount' => new MinorAmount(-1, 'EUR', 2)])],
            [$changed(['expected_amount' => new MinorAmount(1, 'USD', 2)])],
            [$changed(['expected_amount' => new MinorAmount(1, 'EUR', 3)])],
            [$changed(['expected_amount' => 1])],
            [$changed(['source_ref' => 'a|b'])],
            [$changed(['competence_month' => '2043-12', 'payment_month' => '2045-01', 'due_date' => null])],
            [$changed(['unexpected' => true])],
            array_fill(0, 1201, $row),
            ['non_list' => $row],
        ] as $invalid) {
            try {
                $service->preview(2044, 'EUR', 2, $invalid);
                self::fail('Invalid declaration accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
        $this->expectException(InvalidArgumentException::class);
        $service->preview(0, 'EUR', 2, []);
    }
}
