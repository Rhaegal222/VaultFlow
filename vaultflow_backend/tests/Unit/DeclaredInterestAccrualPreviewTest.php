<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Reconciliation\MinorAmount;
use App\Services\Accounting\DeclaredInterestAccrualPreview;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DeclaredInterestAccrualPreviewTest extends TestCase
{
    private function interval(string $start, string $end, int $balance, string $rate,
        string $currency = 'EUR', int $scale = 2): array
    {
        return ['start' => $start, 'end' => $end, 'balance' => new MinorAmount($balance, $currency, $scale),
            'annual_decimal_rate' => $rate];
    }

    public function test_declared_leap_day_and_changing_balance_and_rate_are_exact(): void
    {
        $service = new DeclaredInterestAccrualPreview();
        $result = $service->preview('2044-02-28', '2044-03-02', 'EUR', 2, 366, [
            $this->interval('2044-02-28', '2044-03-01', 13700, '0.0375'),
            $this->interval('2044-03-01', '2044-03-02', 9100, '0.04125'),
        ]);
        self::assertSame(3, $result['covered_days']);
        self::assertTrue($result['declared_coverage_complete']);
        self::assertSame(['numerator' => '1402875000000000000000', 'denominator' => '366000000000000000000'],
            $result['gross_estimate_minor']);
        self::assertNull($result['net_estimate_minor']);
        self::assertNull($result['realized_interest_minor']);
        self::assertFalse($result['ownership_verified']);
        self::assertFalse($result['posting_authority']);
    }

    public function test_complete_zero_is_distinct_from_incomplete_and_tiny_rate_is_retained(): void
    {
        $service = new DeclaredInterestAccrualPreview();
        $zero = $service->preview('2044-03-01', '2044-03-03', 'EUR', 2, 365, [
            $this->interval('2044-03-01', '2044-03-03', 17, '0'),
        ]);
        self::assertSame('0', $zero['gross_estimate_minor']['numerator']);
        $partial = $service->preview('2044-03-01', '2044-03-03', 'EUR', 2, 365, [
            $this->interval('2044-03-01', '2044-03-02', 17, '0'),
        ]);
        self::assertFalse($partial['declared_coverage_complete']);
        self::assertNull($partial['gross_estimate_minor']);
        $tiny = $service->preview('2044-03-01', '2044-03-02', 'EUR', 2, 365, [
            $this->interval('2044-03-01', '2044-03-02', PHP_INT_MAX, '0.000000000000000001'),
        ]);
        self::assertSame((string) PHP_INT_MAX, $tiny['gross_estimate_minor']['numerator']);
    }

    public function test_invalid_scope_and_intervals_fail_closed(): void
    {
        $service = new DeclaredInterestAccrualPreview();
        $first = $this->interval('2044-03-01', '2044-03-02', 17, '0.03');
        foreach ([
            [0, [$first]],
            [367, [$first]],
            [365, []],
            [365, [$first, $first]],
            [365, [$this->interval('2044-03-02', '2044-03-03', 17, '0.03')]],
            [365, [$this->interval('2044-03-01', '2044-03-04', 17, '0.03')]],
            [365, [$this->interval('2044-03-01', '2044-03-02', -1, '0.03')]],
            [365, [$this->interval('2044-03-01', '2044-03-02', 17, '-0.03')]],
            [365, [$this->interval('2044-03-01', '2044-03-02', 17, '3e-2')]],
            [365, [$this->interval('2044-03-01', '2044-03-02', 17, '0.0000000000000000001')]],
            [365, [$this->interval('2044-03-01', '2044-03-02', 17, '0.03', 'USD')]],
            [365, [$this->interval('2044-03-01', '2044-03-02', 17, '0.03', 'EUR', 3)]],
        ] as [$denominator, $intervals]) {
            try {
                $service->preview('2044-03-01', '2044-03-03', 'EUR', 2, $denominator, $intervals);
                self::fail('Invalid accrual accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertNotSame('', $exception->getMessage());
            }
        }
    }
}
