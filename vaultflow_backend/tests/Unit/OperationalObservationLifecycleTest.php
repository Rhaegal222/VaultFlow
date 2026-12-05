<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Observability\OperationalComponent as C;
use App\Services\Observability\OperationalHealth as H;
use App\Services\Observability\OperationalObservationLifecycle as L;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class OperationalObservationLifecycleTest extends TestCase
{
    private function seed(L $lifecycle): void
    {
        self::assertTrue($lifecycle->observeLiveness(H::Healthy));
        foreach ([C::Database, C::Queue, C::Storage] as $component) {
            self::assertTrue($lifecycle->observe($component, H::Healthy));
        }
    }

    public function test_liveness_and_dependency_freshness_including_exact_boundary(): void
    {
        $tick = 10;
        $lifecycle = new L(5, static function () use (&$tick): int { return $tick; });
        self::assertSame(H::Unknown, $lifecycle->evaluate()['readiness']);
        $this->seed($lifecycle);
        $tick = 15;
        self::assertSame(H::Healthy, $lifecycle->evaluate()['readiness']);
        $tick = 16;
        $result = $lifecycle->evaluate();
        self::assertSame(H::Unknown, $result['liveness']);
        self::assertSame(H::Unknown, $result['readiness']);
        $this->seed($lifecycle);
        self::assertSame(H::Healthy, $lifecycle->evaluate()['readiness']);
    }

    public function test_regression_permanently_invalidates_current_lifecycle(): void
    {
        $tick = 10;
        $lifecycle = new L(5, static function () use (&$tick): int { return $tick; });
        $this->seed($lifecycle);
        $tick = 9;
        self::assertSame(H::Unknown, $lifecycle->evaluate()['readiness']);
        $tick = 11;
        self::assertFalse($lifecycle->observe(C::Database, H::Healthy));
        self::assertFalse($lifecycle->observeLiveness(H::Healthy));
        self::assertSame(H::Unknown, $lifecycle->evaluate()['readiness']);
        $replacement = new L(5, static fn (): int => 11);
        self::assertSame(H::Unknown, $replacement->evaluate()['readiness']);
        $this->seed($replacement);
        self::assertSame(H::Healthy, $replacement->evaluate()['readiness']);
    }

    public function test_clock_failure_and_bad_values_fail_closed_without_echo(): void
    {
        foreach ([null, -1, true, '10', 10.0] as $bad) {
            $tick = 10;
            $lifecycle = new L(5, static function () use (&$tick) { return $tick; });
            $this->seed($lifecycle);
            $tick = $bad;
            self::assertSame(H::Unknown, $lifecycle->evaluate()['readiness']);
            $tick = 10;
            self::assertFalse($lifecycle->observeLiveness(H::Healthy));
        }
        $fail = false;
        $lifecycle = new L(5, static function () use (&$fail): int {
            if ($fail) {
                throw new RuntimeException('synthetic_marker');
            }
            return 10;
        });
        $this->seed($lifecycle);
        $fail = true;
        self::assertSame(H::Unknown, $lifecycle->evaluate()['readiness']);
        $fail = false;
        self::assertFalse($lifecycle->observeLiveness(H::Healthy));
    }

    public function test_instances_do_not_share_observations_and_explicit_invalidation(): void
    {
        $first = new L(5, static fn (): int => 10);
        $second = new L(5, static fn (): int => 10);
        $this->seed($first);
        self::assertSame(H::Unknown, $second->evaluate()['readiness']);
        $first->invalidate();
        self::assertSame(H::Unknown, $first->evaluate()['readiness']);
        self::assertFalse($first->observeLiveness(H::Healthy));
        self::assertSame(H::Unknown, $second->evaluate()['readiness']);
    }

    public function test_serialization_is_explicitly_disabled(): void
    {
        $lifecycle = new L(5, static fn (): int => 10);
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('observation_lifecycle_not_serializable');
        serialize($lifecycle);
    }
}
