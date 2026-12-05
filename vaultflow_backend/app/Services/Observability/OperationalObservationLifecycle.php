<?php
declare(strict_types=1);

namespace App\Services\Observability;

use Closure;
use InvalidArgumentException;
use Throwable;

/**
 * Process-local observation lifecycle. Instantiate per lifecycle, never persist
 * or import observations. Declared health is not proof of an actual probe.
 */
final class OperationalObservationLifecycle
{
    private readonly OperationalReadiness $readiness;
    private readonly Closure $clock;
    private readonly int $maxAgeMs;
    private ?int $lastTick = null;
    private bool $invalid = false;
    private array $observations = [];
    private ?array $liveness = null;

    public function __construct(mixed $maxAgeMs, ?Closure $clock = null)
    {
        $this->readiness = new OperationalReadiness($maxAgeMs);
        $this->maxAgeMs = $maxAgeMs;
        $this->clock = $clock ?? static function (): ?int {
            $ns = hrtime(true);
            return is_int($ns) && $ns >= 0 ? intdiv($ns, 1000000) : null;
        };
    }

    private function __clone() {}

    public function __serialize(): array
    {
        throw new InvalidArgumentException('observation_lifecycle_not_serializable');
    }

    public function __unserialize(array $data): void
    {
        throw new InvalidArgumentException('observation_lifecycle_not_serializable');
    }

    public function invalidate(): void
    {
        $this->invalid = true;
        $this->observations = [];
        $this->liveness = null;
    }

    private function tick(): ?int
    {
        if ($this->invalid) {
            return null;
        }
        try {
            $tick = ($this->clock)();
        } catch (Throwable) {
            $this->invalidate();
            return null;
        }
        if (!is_int($tick) || $tick < 0 || ($this->lastTick !== null && $tick < $this->lastTick)) {
            $this->invalidate();
            return null;
        }
        $this->lastTick = $tick;
        return $tick;
    }

    public function observe(OperationalComponent $component, OperationalHealth $health): bool
    {
        if (!in_array($component, [OperationalComponent::Database, OperationalComponent::Queue, OperationalComponent::Storage], true)) {
            throw new InvalidArgumentException('invalid_dependency_observation');
        }
        $tick = $this->tick();
        if ($tick === null) {
            return false;
        }
        $this->observations[$component->value] = DependencyObservation::create($component, $health, $tick);
        return true;
    }

    public function observeLiveness(OperationalHealth $health): bool
    {
        $tick = $this->tick();
        if ($tick === null) {
            return false;
        }
        $this->liveness = ['health' => $health, 'tick' => $tick];
        return true;
    }

    public function evaluate(): array
    {
        $tick = $this->tick();
        $live = OperationalHealth::Unknown;
        if ($tick !== null && $this->liveness !== null
            && $tick - $this->liveness['tick'] <= $this->maxAgeMs) {
            $live = $this->liveness['health'];
        }
        return $this->readiness->evaluate(
            $live,
            $tick,
            $this->observations['database'] ?? null,
            $this->observations['queue'] ?? null,
            $this->observations['storage'] ?? null,
        );
    }
}
