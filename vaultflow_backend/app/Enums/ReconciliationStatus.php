<?php

declare(strict_types=1);

namespace App\Enums;

enum ReconciliationStatus: string
{
    case Unreconciled = 'unreconciled';
    case Candidate = 'candidate';
    case Ambiguous = 'ambiguous';
    case Partial = 'partially_reconciled';
    case Reconciled = 'reconciled';
    case RequiresReview = 'requires_review';
    case Rejected = 'rejected';
    case Reversed = 'reversed';
    case Superseded = 'superseded';
}
