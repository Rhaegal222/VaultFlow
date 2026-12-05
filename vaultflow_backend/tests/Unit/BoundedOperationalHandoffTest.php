<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Observability\BoundedOperationalHandoff as H;
use App\Services\Observability\OperationalComponent as C;
use App\Services\Observability\OperationalEvent as E;
use App\Services\Observability\OperationalEventKind as K;
use App\Services\Observability\OperationalOutcome as O;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class BoundedOperationalHandoffTest extends TestCase
{
    private function event(int $duration): E
    {
        return E::create(K::HttpCompleted, C::Http, O::Ok, $duration);
    }

    public function test_fifo_capacity_and_at_most_once_removal(): void
    {
        $handoff = new H(2, 100);
        $a = $this->event(1);
        $b = $this->event(2);
        self::assertTrue($handoff->offer($a, 0));
        self::assertTrue($handoff->offer($b, 1));
        self::assertFalse($handoff->offer($this->event(3), 2));
        self::assertSame(['queued' => 2, 'dropped' => 1, 'drop_count_inexact' => false], $handoff->status());
        self::assertSame(['state' => 'available', 'event' => $a], $handoff->take(3));
        self::assertSame(['state' => 'available', 'event' => $b], $handoff->take(3));
        self::assertSame(['state' => 'empty', 'event' => null], $handoff->take(3));
    }

    public function test_age_boundary_and_expiration_before_admission(): void
    {
        $handoff = new H(1, 10);
        $a = $this->event(1);
        $b = $this->event(2);
        self::assertTrue($handoff->offer($a, 0));
        self::assertSame(['state' => 'available', 'event' => $a], $handoff->take(10));
        self::assertTrue($handoff->offer($a, 10));
        self::assertTrue($handoff->offer($b, 21));
        self::assertSame(['state' => 'available', 'event' => $b], $handoff->take(31));
        self::assertSame(1, $handoff->status()['dropped']);
        self::assertTrue($handoff->offer($a, 31));
        self::assertSame(['state' => 'empty', 'event' => null], $handoff->take(42));
        self::assertSame(2, $handoff->status()['dropped']);
    }

    public function test_invalid_or_regressing_ticks_never_remove_events(): void
    {
        $handoff = new H(1, 10);
        $a = $this->event(1);
        self::assertTrue($handoff->offer($a, 20));
        foreach ([19, -1, '21', 21.0, true, null] as $tick) {
            self::assertSame(['state' => 'unknown', 'event' => null], $handoff->take($tick));
            self::assertFalse($handoff->offer($a, $tick));
        }
        self::assertSame(1, $handoff->status()['queued']);
        self::assertSame(6, $handoff->status()['dropped']);
        self::assertSame(['state' => 'available', 'event' => $a], $handoff->take(20));
    }

    public function test_loss_counter_saturates_without_wrapping(): void
    {
        $handoff = new H(1, 10, 2);
        $a = $this->event(1);
        self::assertTrue($handoff->offer($a, 0));
        self::assertFalse($handoff->offer($a, 0));
        self::assertFalse($handoff->offer($a, 0));
        self::assertSame(['queued' => 1, 'dropped' => 2, 'drop_count_inexact' => false], $handoff->status());
        self::assertSame(['state' => 'empty', 'event' => null], $handoff->take(11));
        self::assertSame(['queued' => 0, 'dropped' => 2, 'drop_count_inexact' => true], $handoff->status());
    }

    public function test_clone_cannot_share_queue_with_independent_counters(): void
    {
        $handoff = new H(1, 1, 2);
        self::assertTrue($handoff->offer($this->event(1), 0));
        try {
            clone $handoff;
            self::fail('Expected clone rejection');
        } catch (\Error $exception) {
            self::assertSame(['queued' => 1, 'dropped' => 0, 'drop_count_inexact' => false], $handoff->status());
        }
        self::assertSame(['state' => 'empty', 'event' => null], $handoff->take(2));
        self::assertSame(1, $handoff->status()['dropped']);
    }

    public function test_serialization_is_disabled(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('handoff_not_serializable');
        serialize(new H(1, 1));
    }

    public function test_configuration_is_strict_and_bounded(): void
    {
        foreach ([[0, 10, 1], [1025, 10, 1], [true, 10, 1], [1, 0, 1], [1, '10', 1], [1, 10, 0], [1, 10, 2147483648]] as $args) {
            try {
                new H(...$args);
                self::fail('Expected rejection');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('invalid_handoff_bounds', $exception->getMessage());
            }
        }
    }
}
