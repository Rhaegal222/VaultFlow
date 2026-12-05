<?php

declare(strict_types=1);

namespace App\Data\Fiscal;

enum FiscalStatus: string
{
    case Verified = 'VERIFIED';
    case Estimated = 'ESTIMATED';
    case Unknown = 'UNKNOWN';
    case Unsupported = 'UNSUPPORTED';
    case RequiresReview = 'REQUIRES_REVIEW';
}
