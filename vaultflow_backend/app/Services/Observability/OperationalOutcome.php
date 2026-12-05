<?php
declare(strict_types=1);
namespace App\Services\Observability;

enum OperationalOutcome: string
{
    case Ok = 'ok';
    case Rejected = 'rejected';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Unknown = 'unknown';
}
