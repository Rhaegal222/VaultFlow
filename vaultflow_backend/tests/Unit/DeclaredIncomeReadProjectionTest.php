<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Reconciliation\MinorAmount;
use App\Services\Accounting\DeclaredIncomeReadProjection;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DeclaredIncomeReadProjectionTest extends TestCase
{
    private function schedule(string $source, string $month, ?int $minor, int $lag = 0): array
    {
        return [
            'source_ref' => $source, 'revision_ref' => 'rev-a', 'payment_kind' => 'ordinary',
            'valid_from_month' => $month, 'valid_until_month' => $month,
            'payment_lag_months' => $lag, 'competence_months' => range(1, 12),
            'due_day' => null, 'expected_amount' => $minor === null ? null : new MinorAmount($minor, 'EUR', 2),
        ];
    }

    public function test_selected_month_separates_competence_payment_and_unknown_actuals(): void
    {
        $service = new DeclaredIncomeReadProjection();
        $schedules = [$this->schedule('a', '2043-12', 71, 1),
            $this->schedule('b', '2044-01', 23, 1)];
        $view = $service->preview('2044-01', 'EUR', 2, $schedules);
        self::assertSame(['minorUnits' => '23', 'currency' => 'EUR', 'scale' => 2], $view['selected']['competence']['expected']);
        self::assertSame(['minorUnits' => '71', 'currency' => 'EUR', 'scale' => 2], $view['selected']['payment']['expected']);
        self::assertCount(12, $view['series']);
        self::assertCount(2, $view['selected_occurrences']);
        self::assertSame('94', $view['annual']['payment']['expected']['minorUnits']);
        self::assertSame('23', $view['annual']['competence']['expected']['minorUnits']);
        foreach (['actual_income', 'actual_net_expense', 'actual_savings', 'net_worth', 'comparison', 'observed_at'] as $field) {
            self::assertNull($view[$field]);
        }
        self::assertSame('unknown', $view['actual_coverage']);
        self::assertFalse($view['ownership_verified']);
        self::assertFalse($view['posting_authority']);
        self::assertFalse($view['schedule_coverage_verified']);
        self::assertSame($view, $service->preview('2044-01', 'EUR', 2, array_reverse($schedules)));
    }

    public function test_zero_unknown_empty_and_partial_are_not_interchangeable(): void
    {
        $service = new DeclaredIncomeReadProjection();
        $schedules = [$this->schedule('a', '2044-01', 0), $this->schedule('a', '2044-02', null),
            $this->schedule('a', '2044-03', 17), $this->schedule('b', '2044-03', null)];
        $view = $service->preview('2044-03', 'EUR', 2, $schedules);
        self::assertSame('declared', $view['series'][0]['payment']['status']);
        self::assertSame('0', $view['series'][0]['payment']['expected']['minorUnits']);
        self::assertSame('unknown', $view['series'][1]['payment']['status']);
        self::assertNull($view['series'][1]['payment']['known_declared_subtotal']);
        self::assertSame('partial', $view['selected']['payment']['status']);
        self::assertNull($view['selected']['payment']['expected']);
        self::assertSame('17', $view['selected']['payment']['known_declared_subtotal']['minorUnits']);
        self::assertSame('no_declared_occurrences', $view['series'][3]['payment']['status']);
        self::assertNull($view['series'][3]['payment']['expected']);
        self::assertNull($view['series'][3]['payment']['known_declared_subtotal']);
        self::assertNull($view['annual']['payment']['expected']);
        self::assertSame('17', $view['annual']['payment']['known_declared_subtotal']['minorUnits']);
        self::assertNull($view['selected']['payment']['verified_expected']);
    }

    public function test_invalid_scope_is_rejected_by_existing_producer(): void
    {
        $service = new DeclaredIncomeReadProjection();
        $schedule = $this->schedule('a', '2044-01', 1);
        foreach ([
            ['2044-13', 'EUR', 2, []],
            ['2044-1', 'EUR', 2, []],
            ['2044-01', 'USD', 2, [$schedule]],
            ['2044-01', 'EUR', 2, [$schedule, $schedule]],
        ] as $args) {
            try {
                $service->preview(...$args);
                self::fail('Invalid projection accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
    }
}
