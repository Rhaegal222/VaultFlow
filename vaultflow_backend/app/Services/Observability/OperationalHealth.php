<?php
declare(strict_types=1);

namespace App\Services\Observability;

enum OperationalHealth: string
{
    case Healthy = 'healthy';
    case Unhealthy = 'unhealthy';
    case Unknown = 'unknown';
}
