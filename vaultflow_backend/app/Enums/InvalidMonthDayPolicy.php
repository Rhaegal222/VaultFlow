<?php

declare(strict_types=1);

namespace App\Enums;

/** Explicit caller selection; no default product policy. */
enum InvalidMonthDayPolicy: string
{
    case Clamp = 'clamp';
    case Skip = 'skip';
    case Reject = 'reject';
}
