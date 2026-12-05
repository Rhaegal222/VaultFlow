<?php
declare(strict_types=1);
namespace App\Services\Observability;

enum OperationalComponent: string
{
    case Http = 'http';
    case Worker = 'worker';
    case Database = 'database';
    case Queue = 'queue';
    case Storage = 'storage';
    case Telemetry = 'telemetry';
}
