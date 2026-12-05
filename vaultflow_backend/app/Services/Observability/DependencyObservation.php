<?php
declare(strict_types=1);

namespace App\Services\Observability;

use InvalidArgumentException;

/** Declared same-clock observation, not an actual dependency probe. */
final readonly class DependencyObservation
{
    private function __construct(
        public OperationalComponent $component,
        public OperationalHealth $health,
        public int $observedTick,
    ) {}

    public static function create(
        OperationalComponent $component,
        OperationalHealth $health,
        mixed $observedTick,
    ): self {
        if (!in_array($component, [OperationalComponent::Database, OperationalComponent::Queue, OperationalComponent::Storage], true)
            || !is_int($observedTick) || $observedTick < 0) {
            throw new InvalidArgumentException('invalid_dependency_observation');
        }
        return new self($component, $health, $observedTick);
    }
}
