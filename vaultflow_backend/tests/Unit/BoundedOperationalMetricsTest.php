<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Observability\BoundedOperationalMetrics as M;
use App\Services\Observability\OperationalComponent as C;
use App\Services\Observability\OperationalEvent as E;
use App\Services\Observability\OperationalEventKind as K;
use App\Services\Observability\OperationalOutcome as O;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class BoundedOperationalMetricsTest extends TestCase
{
    public function test_empty_snapshot_and_exact_non_cumulative_buckets(): void
    {
        $metrics = new M();
        self::assertSame([], $metrics->snapshot()['series']);
        foreach ([0, 10, 11, 100, 101, 1000, 1001, 10000, 10001, 2147483647] as $duration) {
            self::assertTrue($metrics->record(E::create(K::HttpCompleted, C::Http, O::Ok, $duration)));
        }
        $snapshot = $metrics->snapshot();
        self::assertSame([10, 100, 1000, 10000], $snapshot['duration_upper_bounds_ms']);
        self::assertSame(10, $snapshot['series'][0]['observations']);
        self::assertSame([2, 2, 2, 2, 2], $snapshot['series'][0]['duration_buckets']);
        self::assertNull($snapshot['series'][0]['last_count']);
        self::assertSame(0, $snapshot['dropped_observations']);
    }

    public function test_capacity_and_saturation_preserve_existing_series(): void
    {
        $metrics = new M(1, 2);
        $event = E::create(K::HttpCompleted, C::Http, O::Ok, 1);
        $other = E::create(K::JobCompleted, C::Worker, O::Ok, 99);
        self::assertTrue($metrics->record($event));
        self::assertFalse($metrics->record($other));
        self::assertTrue($metrics->record($event));
        $before = $metrics->snapshot()['series'];
        self::assertFalse($metrics->record($event));
        self::assertFalse($metrics->snapshot()['drop_count_inexact']);
        self::assertFalse($metrics->record($other));
        $after = $metrics->snapshot();
        self::assertSame($before, $after['series']);
        self::assertSame(2, $after['series'][0]['observations']);
        self::assertSame(2, $after['dropped_observations']);
        self::assertTrue($after['drop_count_inexact']);
    }

    public function test_count_is_last_accepted_measurement_not_sum_and_snapshot_is_detached(): void
    {
        $metrics = new M();
        foreach ([9, 3, 0] as $count) {
            self::assertTrue($metrics->record(E::create(K::QueuePressure, C::Queue, O::Ok, null, $count)));
        }
        $snapshot = $metrics->snapshot();
        self::assertSame(3, $snapshot['series'][0]['observations']);
        self::assertSame(0, $snapshot['series'][0]['last_count']);
        $snapshot['series'][0]['last_count'] = 999;
        self::assertSame(0, $metrics->snapshot()['series'][0]['last_count']);
    }

    public function test_invalid_bounds_rejected_without_input_echo(): void
    {
        foreach ([[0, 1], [181, 1], [true, 1], ['1', 1], [1, 0], [1, 2147483648], [1, 1.0]] as [$capacity, $limit]) {
            try {
                new M($capacity, $limit);
                self::fail('Expected rejection');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('invalid_metrics_bounds', $exception->getMessage());
            }
        }
    }
}
