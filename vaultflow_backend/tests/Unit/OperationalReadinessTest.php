<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Observability\DependencyObservation as D;
use App\Services\Observability\OperationalComponent as C;
use App\Services\Observability\OperationalHealth as H;
use App\Services\Observability\OperationalReadiness as R;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class OperationalReadinessTest extends TestCase
{
    public function test_liveness_is_not_readiness_and_fresh_failure_dominates_unknown(): void
    {
        $r = new R(10);
        $empty = $r->evaluate(H::Healthy, 20);
        self::assertSame(H::Healthy, $empty['liveness']);
        self::assertSame(H::Unknown, $empty['readiness']);
        self::assertSame(['database' => H::Unknown, 'queue' => H::Unknown, 'storage' => H::Unknown], $empty['dependencies']);
        $failure = $r->evaluate(H::Healthy, 20, D::create(C::Database, H::Unhealthy, 20));
        self::assertSame(H::Healthy, $failure['liveness']);
        self::assertSame(H::Unhealthy, $failure['readiness']);
    }

    public function test_exact_freshness_boundary_and_recovery(): void
    {
        $r = new R(10);
        $database = D::create(C::Database, H::Healthy, 10);
        $queue = D::create(C::Queue, H::Healthy, 10);
        $storage = D::create(C::Storage, H::Healthy, 10);
        self::assertSame(H::Healthy, $r->evaluate(H::Healthy, 20, $database, $queue, $storage)['readiness']);
        self::assertSame(H::Unknown, $r->evaluate(H::Healthy, 21, $database, $queue, $storage)['readiness']);
        $failed = D::create(C::Queue, H::Unhealthy, 21);
        self::assertSame(H::Unhealthy, $r->evaluate(H::Healthy, 21, $database, $failed, $storage)['readiness']);
        self::assertSame(H::Unknown, $r->evaluate(H::Healthy, 32, $database, $failed, $storage)['readiness']);
        self::assertSame(H::Healthy, $r->evaluate(H::Healthy, 32,
            D::create(C::Database, H::Healthy, 32),
            D::create(C::Queue, H::Healthy, 32),
            D::create(C::Storage, H::Healthy, 32))['readiness']);
    }

    public function test_future_wrong_slot_invalid_clock_and_unknown_are_not_healthy(): void
    {
        $r = new R(10);
        $db = D::create(C::Database, H::Healthy, 20);
        $queue = D::create(C::Queue, H::Healthy, 20);
        $storage = D::create(C::Storage, H::Healthy, 20);
        foreach ([-1, '20', 20.0, true, null, 19] as $tick) {
            self::assertSame(H::Unknown, $r->evaluate(H::Healthy, $tick, $db, $queue, $storage)['readiness']);
        }
        self::assertSame(H::Unknown, $r->evaluate(H::Healthy, 20, $queue, $queue, $storage)['readiness']);
        self::assertSame(H::Unknown, $r->evaluate(H::Healthy, 20, $db, D::create(C::Queue, H::Unknown, 20), $storage)['readiness']);
        self::assertSame(H::Unknown, $r->evaluate(H::Unknown, 20, $db, $queue, $storage)['readiness']);
        self::assertSame(H::Unhealthy, $r->evaluate(H::Unhealthy, 20, $db, $queue, $storage)['readiness']);
    }

    public function test_invalid_bounds_and_observations_rejected_without_echo(): void
    {
        foreach ([0, -1, 2147483648, '10', true, 10.0] as $age) {
            try {
                new R($age);
                self::fail('Expected rejection');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('invalid_readiness_age', $exception->getMessage());
            }
        }
        foreach ([[C::Http, 1], [C::Database, -1], [C::Queue, '1'], [C::Storage, true]] as [$component, $tick]) {
            try {
                D::create($component, H::Healthy, $tick);
                self::fail('Expected rejection');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('invalid_dependency_observation', $exception->getMessage());
            }
        }
    }
}
