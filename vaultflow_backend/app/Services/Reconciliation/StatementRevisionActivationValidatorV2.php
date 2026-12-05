<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\User;

/** Internal port. P3 owns the implementation; no default permissive binding. */
interface StatementRevisionActivationValidatorV2
{
    /**
     * Called only inside the producer's verified document/owner transaction.
     * Derive and lock all affected owned accounts, recheck scope and both state
     * pins, authenticate alias/consumption and every explicit disposition, and
     * reject incomplete or unknown evidence. No document lock expansion, ledger
     * writes, promotion, or recursive call to withVerifiedConsumptionScope.
     * Return the complete ordered correction facts for independent V2 hashing.
     * A normal return validates intent recording only, never activation.
     */
    public function validateLocked(User $owner, array $verifiedScope, array $request): array;
}
