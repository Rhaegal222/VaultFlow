<?php
declare(strict_types=1);
namespace App\Services\Observability;

use InvalidArgumentException;

/** Inert value; no logging, clock, transport or business authority. */
final readonly class OperationalEvent
{
    private function __construct(
        public OperationalEventKind $kind,
        public OperationalComponent $component,
        public OperationalOutcome $outcome,
        public ?int $durationMs,
        public ?int $count,
    ) {}

    // Mixed scalar inputs prevent weak-caller coercion of strings or booleans.
    public static function create(
        OperationalEventKind $kind,
        OperationalComponent $component,
        OperationalOutcome $outcome,
        mixed $durationMs = null,
        mixed $count = null,
    ): self {
        $durationValid = is_int($durationMs) && $durationMs >= 0 && $durationMs <= 2147483647;
        $countValid = is_int($count) && $count >= 0 && $count <= 2147483647;
        $valid = match ($kind) {
            OperationalEventKind::HttpCompleted => $component === OperationalComponent::Http && $durationValid && $count === null,
            OperationalEventKind::JobCompleted => $component === OperationalComponent::Worker && $durationValid && $count === null,
            OperationalEventKind::DependencyCheck => in_array($component, [OperationalComponent::Database, OperationalComponent::Queue, OperationalComponent::Storage], true) && $durationValid && $count === null,
            OperationalEventKind::QueuePressure => $component === OperationalComponent::Queue && $durationMs === null && $countValid,
            OperationalEventKind::ResourceLimit => $durationMs === null && $countValid && $outcome !== OperationalOutcome::Ok,
            OperationalEventKind::TelemetryLoss => $component === OperationalComponent::Telemetry && $durationMs === null && $countValid && $count > 0 && $outcome !== OperationalOutcome::Ok,
        };
        if (!$valid) {
            throw new InvalidArgumentException('invalid_operational_event');
        }
        return new self($kind, $component, $outcome, $durationMs, $count);
    }
}
