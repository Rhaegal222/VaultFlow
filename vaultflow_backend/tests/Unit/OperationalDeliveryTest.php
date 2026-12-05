<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Observability\OperationalComponent as C;
use App\Services\Observability\OperationalDelivery as D;
use App\Services\Observability\OperationalEvent as E;
use App\Services\Observability\OperationalEventKind as K;
use App\Services\Observability\OperationalOutcome as O;
use App\Services\Observability\OperationalSink as S;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class OperationalDeliveryTest extends TestCase
{
    private function event(): E
    {
        return E::create(K::HttpCompleted, C::Http, O::Ok, 1);
    }

    public function test_single_attempt_and_unconfirmed_loss_without_exception_echo(): void
    {
        $sink = new class implements S {
            public int $calls = 0;
            public function accept(E $event): bool
            {
                return match (++$this->calls) {
                    1 => true,
                    2 => false,
                    default => throw new RuntimeException('synthetic_marker'),
                };
            }
        };
        $delivery = new D($sink, 2);
        self::assertTrue($delivery->deliver($this->event()));
        self::assertFalse($delivery->deliver($this->event()));
        self::assertFalse($delivery->deliver($this->event()));
        self::assertSame(['unconfirmed' => 2, 'count_inexact' => false], $delivery->status());
        self::assertFalse($delivery->deliver($this->event()));
        self::assertSame(['unconfirmed' => 2, 'count_inexact' => true], $delivery->status());
        self::assertSame(4, $sink->calls);
    }

    public function test_reentrant_delivery_is_rejected_without_second_sink_call(): void
    {
        $sink = new class implements S {
            public D $delivery;
            public int $calls = 0;
            public function accept(E $event): bool
            {
                ++$this->calls;
                return $this->delivery->deliver($event);
            }
        };
        $delivery = new D($sink);
        $sink->delivery = $delivery;
        self::assertFalse($delivery->deliver($this->event()));
        self::assertSame(1, $sink->calls);
        self::assertSame(['unconfirmed' => 2, 'count_inexact' => false], $delivery->status());
    }

    public function test_invalid_bounds_fail_without_sink_invocation(): void
    {
        $sink = new class implements S {
            public int $calls = 0;
            public function accept(E $event): bool
            {
                ++$this->calls;
                return true;
            }
        };
        foreach ([0, -1, true, '1', 1.0, 2147483648] as $limit) {
            try {
                new D($sink, $limit);
                self::fail('Expected rejection');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('invalid_delivery_limit', $exception->getMessage());
            }
        }
        self::assertSame(0, $sink->calls);
    }
}
