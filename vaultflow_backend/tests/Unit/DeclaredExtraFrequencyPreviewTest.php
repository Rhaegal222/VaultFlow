<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\Contributions\DeclaredExtraFrequencyPreview;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DeclaredExtraFrequencyPreviewTest extends TestCase
{
    public function test_declared_counts_preserve_deficit_and_zero_without_authority(): void
    {
        $service = new DeclaredExtraFrequencyPreview();
        foreach ([
            [3, 1, 2, 2, 'declared_remaining'],
            [3, 3, 0, 0, 'declared_exhausted'],
            [3, 4, -1, 0, 'declared_exceeded'],
            [0, 0, 0, 0, 'declared_exhausted'],
            [10000, 0, 10000, 10000, 'declared_remaining'],
            [0, 10000, -10000, 0, 'declared_exceeded'],
        ] as [$limit, $count, $remaining, $ceiling, $status]) {
            $result = $service->inspect('2048-02', '2048-02-29', $limit, $count, true);
            self::assertSame($status, $result['status']);
            self::assertSame($remaining, $result['declared_remaining_count']);
            self::assertSame($ceiling, $result['diagnostic_remaining_count']);
            self::assertFalse($result['frequency_verified']);
            self::assertFalse($result['qualified']);
            self::assertFalse($result['action_authority']);
            self::assertNull($result['eligible']);
            self::assertNull($result['proposed_extra_minor']);
        }
    }

    public function test_unknown_and_incomplete_counts_are_not_exhausted(): void
    {
        $service = new DeclaredExtraFrequencyPreview();
        foreach ([[null, 0, true], [0, null, true], [0, 0, null], [2, 3, false],
            [null, null, null]] as [$limit, $count, $complete]) {
            $result = $service->inspect('2048-02', '2048-02-01', $limit, $count, $complete);
            self::assertSame('unknown', $result['status']);
            self::assertNull($result['declared_remaining_count']);
            self::assertNull($result['diagnostic_remaining_count']);
            self::assertNull($result['eligible']);
            self::assertFalse($result['action_authority']);
        }
    }

    public function test_invalid_period_date_and_count_are_rejected(): void
    {
        $service = new DeclaredExtraFrequencyPreview();
        foreach ([
            ['2048-02', '2048-03-01', 1, 0],
            ['2047-02', '2047-02-29', 1, 0],
            ['2048-13', '2048-02-01', 1, 0],
            ['2048-2', '2048-02-01', 1, 0],
            ['2048-02', "2048-02-01\n", 1, 0],
            ['2048-02', '2048-02-01', -1, 0],
            ['2048-02', '2048-02-01', 1, -1],
            ['2048-02', '2048-02-01', 10001, 0],
            ['2048-02', '2048-02-01', 1, 10001],
        ] as [$period, $asOf, $limit, $count]) {
            try {
                $service->inspect($period, $asOf, $limit, $count, true);
                self::fail('Invalid declared frequency accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('Invalid declared frequency scope or count.', $exception->getMessage());
            }
        }
    }
}
