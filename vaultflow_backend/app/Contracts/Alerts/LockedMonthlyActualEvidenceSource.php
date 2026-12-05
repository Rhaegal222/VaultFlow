<?php

declare(strict_types=1);

namespace App\Contracts\Alerts;

use App\Models\User;
use Closure;

/**
 * P3 integration contract, implemented by an internal unbound QA adapter.
 * Acquire the canonical document -> owner -> account locks, evaluate fresh
 * evidence and invoke the callback once inside that same transaction.
 * Propagate failure and return only after successful commit.
 */
interface LockedMonthlyActualEvidenceSource
{
    public function withCurrentMonthlyActual(User $owner, array $rule, Closure $consume): array;
}
