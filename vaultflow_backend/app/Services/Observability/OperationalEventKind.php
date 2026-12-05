<?php
declare(strict_types=1);
namespace App\Services\Observability;

enum OperationalEventKind: string
{
    case HttpCompleted = 'http_completed';
    case JobCompleted = 'job_completed';
    case DependencyCheck = 'dependency_check';
    case QueuePressure = 'queue_pressure';
    case ResourceLimit = 'resource_limit';
    case TelemetryLoss = 'telemetry_loss';
}
