<?php
declare(strict_types=1);

namespace App\Services\Observability;

use InvalidArgumentException;

/** Pure internal evaluation. No probes, endpoint, clock or permission grant. */
final class OperationalReadiness
{
    private const MAX_AGE = 2147483647;
    private const REQUIRED = [
        OperationalComponent::Database,
        OperationalComponent::Queue,
        OperationalComponent::Storage,
    ];

    private readonly int $maxAgeMs;

    public function __construct(mixed $maxAgeMs)
    {
        if (!is_int($maxAgeMs) || $maxAgeMs < 1 || $maxAgeMs > self::MAX_AGE) {
            throw new InvalidArgumentException('invalid_readiness_age');
        }
        $this->maxAgeMs = $maxAgeMs;
    }

    /**
     * Fixed three slots; null means missing. All ticks must originate in the same
     * monotonic domain. Liveness is independently supplied, never inferred.
     * No public response serialization is defined here.
     */
    public function evaluate(
        OperationalHealth $liveness,
        mixed $nowTick,
        ?DependencyObservation $database = null,
        ?DependencyObservation $queue = null,
        ?DependencyObservation $storage = null,
    ): array {
        $states = [];
        $slots = [$database, $queue, $storage];
        foreach (self::REQUIRED as $index => $component) {
            $observation = $slots[$index];
            $state = OperationalHealth::Unknown;
            if (is_int($nowTick) && $nowTick >= 0
                && $observation !== null && $observation->component === $component
                && $observation->observedTick <= $nowTick
                && $nowTick - $observation->observedTick <= $this->maxAgeMs) {
                $state = $observation->health;
            }
            $states[$component->value] = $state;
        }
        $readiness = OperationalHealth::Healthy;
        foreach ($states as $state) {
            if ($state === OperationalHealth::Unhealthy) {
                $readiness = OperationalHealth::Unhealthy;
                break;
            }
            if ($state === OperationalHealth::Unknown) {
                $readiness = OperationalHealth::Unknown;
            }
        }
        // A nonhealthy process cannot be declared ready, even with healthy dependencies.
        if ($liveness === OperationalHealth::Unhealthy) {
            $readiness = OperationalHealth::Unhealthy;
        } elseif ($liveness === OperationalHealth::Unknown && $readiness === OperationalHealth::Healthy) {
            $readiness = OperationalHealth::Unknown;
        }
        return ['liveness' => $liveness, 'readiness' => $readiness, 'dependencies' => $states];
    }
}
