<?php

declare(strict_types=1);

namespace App\Services\Alerts;

use App\Contracts\Alerts\LockedMonthlyActualEvidenceSource;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

/** Unbound candidate; only a reviewed canonical producer may supply this port. */
final readonly class AlertIncidentEvaluationService
{
    public function __construct(private LockedMonthlyActualEvidenceSource $source,
        private MonthlyActualAlertEvaluator $evaluator, private AlertIncidentJournal $journal) {}

    public function evaluate(User $owner, string $observationId, string $ruleId, int $ruleRevision,
        array $rule, bool $prepareHeld): array
    {
        $this->evaluator->evaluate($rule, null);
        if (! is_int($owner->getKey()) || ($rule['owner_id'] ?? null) !== $owner->getKey()) {
            throw new InvalidArgumentException('Invalid owner-scoped alert rule.');
        }
        if (DB::transactionLevel() !== 0 || DB::connection()->getPdo()->inTransaction()) {
            throw new LogicException('Canonical alert producer must own the outer transaction.');
        }
        // The source owns the canonical lock hierarchy and the transaction.
        // Never fall back to the unlocked read adapter or a cached comparison.
        return $this->source->withCurrentMonthlyActual($owner, $rule,
            fn (array $evidence): array => $this->journal->recordLocked(
                $owner, $observationId, $ruleId, $ruleRevision, $rule, $evidence, $prepareHeld));
    }
}
