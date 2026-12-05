<?php
declare(strict_types=1);
namespace App\Services\Observability;

/** Explicit allowlist; never serializes arbitrary objects or context. */
final class OperationalEventSerializer
{
    public static function encode(OperationalEvent $event): string
    {
        return json_encode([
            'version' => 1,
            'event' => $event->kind->value,
            'component' => $event->component->value,
            'outcome' => $event->outcome->value,
            'duration_ms' => $event->durationMs,
            'count' => $event->count,
        ], JSON_THROW_ON_ERROR);
    }

    /** @return array{event:string,component:string,outcome:string} */
    public static function metricLabels(OperationalEvent $event): array
    {
        return [
            'event' => $event->kind->value,
            'component' => $event->component->value,
            'outcome' => $event->outcome->value,
        ];
    }
}
