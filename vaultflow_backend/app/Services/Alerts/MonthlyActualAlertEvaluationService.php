<?php

declare(strict_types=1);

namespace App\Services\Alerts;

use App\Contracts\Alerts\MonthlyActualEvidenceSource;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use Throwable;

/** Internal read-only comparison. Caller owns authentication and server-owned rule selection. */
final readonly class MonthlyActualAlertEvaluationService
{
    public function __construct(
        private MonthlyActualEvidenceSource $source,
        private MonthlyActualAlertEvaluator $evaluator,
    ) {}

    public function evaluate(User $owner, array $rule): array
    {
        // Validate the entire comparison before querying any evidence.
        $unavailable = $this->evaluator->evaluate($rule, null);
        $ownerId = $owner->getKey();
        if (! is_int($ownerId) || $ownerId < 1 || ($rule['owner_id'] ?? null) !== $ownerId) {
            throw new InvalidArgumentException('Invalid owner-scoped alert rule.');
        }

        // Preserve the canonical document -> owner -> account lock order.
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'pgsql' || $connection->transactionLevel() !== 0
            || $connection->getPdo()->inTransaction()
            || $owner->getConnection() !== $connection
            || (new Asset())->getConnection() !== $connection) {
            throw new LogicException('Alert evidence requires the owning PostgreSQL connection without an outer transaction.');
        }

        try {
            $persistedOwner = User::query()->whereKey($ownerId)->first();
            if ($persistedOwner === null) {
                return $unavailable;
            }
            $ids = $rule['required_asset_ids'];
            $owned = Asset::query()->where('user_id', $ownerId)->whereIn('id', $ids)
                ->orderBy('id')->pluck('id')->all();
            if ($owned !== $ids) {
                return $unavailable;
            }

            // The producer repeats ownership and current evidence checks
            // under its own locks. The precheck is not a durable grant.
            $evidence = $this->source->monthlyActual($persistedOwner, $ids, $rule['month'],
                $rule['currency'], $rule['scale'], $rule['metric']);
            return $this->evaluator->evaluate($rule, $evidence);
        } catch (Throwable) {
            // No raw exceptions or private evidence escape the comparison.
            return $unavailable;
        }
    }
}
