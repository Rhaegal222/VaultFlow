<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Reconciliation\DateRange;
use App\Services\Reconciliation\StatementCoverageService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class StatementCoverageServiceTest extends TestCase
{
    public function test_quarter_and_arbitrary_overlapping_ranges_merge_across_leap_day(): void
    {
        $result = (new StatementCoverageService())->calculate(new DateRange('2040-01-01', '2040-05-12'), [
            new DateRange('2040-04-01', '2040-05-12'),
            new DateRange('2040-02-29', '2040-04-03'),
            new DateRange('2040-01-01', '2040-03-31'),
        ]);
        self::assertSame('complete', $result['status']);
        self::assertEquals([new DateRange('2040-01-01', '2040-05-12')], $result['covered']);
        self::assertSame([], $result['missing']);
    }

    public function test_internal_and_edge_gaps_are_inclusive(): void
    {
        $result = (new StatementCoverageService())->calculate(new DateRange('2040-02-01', '2040-04-30'), [
            new DateRange('2040-02-02', '2040-02-28'),
            new DateRange('2040-03-01', '2040-04-29'),
        ]);
        self::assertSame('partial', $result['status']);
        self::assertEquals([
            new DateRange('2040-02-01', '2040-02-01'),
            new DateRange('2040-02-29', '2040-02-29'),
            new DateRange('2040-04-30', '2040-04-30'),
        ], $result['missing']);
    }

    public function test_missing_source_and_outside_range_do_not_imply_zero_activity(): void
    {
        $range = new DateRange('2040-03-01', '2040-03-31');
        $result = (new StatementCoverageService())->calculate($range, [new DateRange('2040-04-01', '2040-04-30')]);
        self::assertSame('unobserved', $result['status']);
        self::assertEquals([$range], $result['missing']);
    }

    public function test_invalid_date_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new DateRange('2041-02-29', '2041-03-01');
    }
}
