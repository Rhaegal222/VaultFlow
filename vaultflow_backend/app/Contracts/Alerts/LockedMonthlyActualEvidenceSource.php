<?php

declare(strict_types=1);

namespace App\Contracts\Alerts;

use App\Models\User;
use Closure;

/**
 * Future P3 integration contract, not implemented or bound on P5.
 * Acquire the canonical document -> owner -> account locks, evaluate fresh
 * evidence and invoke the callback once inside that same transaction.
 * Propagate failure and return only after successful commit.
 */
interface LockedMonthlyActualEvidenceSource
{
    public function withCurrentMonthlyActual(User $owner, array $rule, Closure $consume): array;
}
