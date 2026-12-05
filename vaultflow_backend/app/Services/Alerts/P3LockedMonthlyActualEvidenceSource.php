<?php

declare(strict_types=1);

namespace App\Services\Alerts;

use App\Contracts\Alerts\LockedMonthlyActualEvidenceSource;
use App\Models\User;
use App\Services\Accounting\FinancialAlertEvidence;
use Closure;
use InvalidArgumentException;

/** Internal integrated-QA adapter; no container binding or notification authority. */
final readonly class P3LockedMonthlyActualEvidenceSource implements LockedMonthlyActualEvidenceSource
{
    public function __construct(private FinancialAlertEvidence $producer,
        private MonthlyActualAlertEvaluator $evaluator) {}

    public function withCurrentMonthlyActual(User $owner, array $rule, Closure $consume): array
    {
        $this->evaluator->evaluate($rule, null);
        $ownerId = $owner->getKey();
        if (! $owner->exists || ! is_int($ownerId) || $ownerId < 1 || ($rule['owner_id'] ?? null) !== $ownerId) {
            throw new InvalidArgumentException('Invalid owner-scoped alert rule.');
        }

        // The P3 producer owns the outer transaction, fresh evidence and locks.
        // Never catch, retry, or fall back to an unlocked comparison.
        return $this->producer->withCurrentMonthlyActual($owner, $rule['required_asset_ids'],
            $rule['month'], $rule['currency'], $rule['scale'], $rule['metric'], $consume);
    }
}
