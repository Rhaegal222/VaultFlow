<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Models\Asset;
use App\Models\FinancialDocument;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use LogicException;
use Illuminate\Validation\ValidationException;

/** Internal P3 evidence producer for P5 alerts; no evaluation or notification authority. */
final class FinancialAlertEvidence
{
    private const METRICS = ['income_minor', 'net_expense_minor', 'savings_minor'];

    public function __construct(private readonly FinancialAnalyticsService $analytics) {}

    public function monthlyActual(User $owner, array $assetIds, string $month, string $currency, int $scale, string $metric): array
    {
        if (! in_array($metric, self::METRICS, true)) {
            throw ValidationException::withMessages(['metric' => 'Unsupported monthly actual metric.']);
        }

        // Do not catch producer/authorization errors and convert them into a
        // successful zero or no-trigger response. The consumer must handle failure.
        $actual = $this->analytics->actualMonth($owner, $assetIds, $month, $currency, $scale);
        $stale = false;
        $attestations = [];
        foreach ($actual['accounts'] as $account) {
            $stale = $stale || $account['attestation_current'] === 'review_required';
            $attestations[] = [
                'asset_id' => $account['asset_id'],
                'attestation_id' => $account['attestation_id'],
                'attestation_digest' => $account['attestation_digest'],
                'current_validity' => $account['attestation_current'],
            ];
        }
        $status = $actual['qualified'] ? 'known' : ($stale ? 'stale' : 'unknown');

        return [
            'contract' => 'scoped_monthly_actual_alert_evidence_v1',
            'metric' => $metric, 'status' => $status,
            'value_minor' => $status === 'known' ? $actual['actual'][$metric] : null,
            'month' => $actual['month'], 'period' => $actual['period'],
            'currency' => $actual['currency'], 'scale' => $actual['scale'],
            'required_asset_ids' => $actual['required_asset_ids'],
            'scope_is_owner_wide' => false, 'attestations' => $attestations,
            'blockers' => $actual['blockers'], 'observed_at' => $actual['observed_at'],
            'posting_authority' => false, 'notification_authority' => false,
        ];
    }

    /**
     * Trusted internal consumer only. The consumer must use the same connection,
     * not control transactions, acquire earlier locks, retry or perform external
     * side effects. P5 owns rule validation and the incident journal.
     */
    public function withCurrentMonthlyActual(User $owner, array $assetIds, string $month, string $currency,
        int $scale, string $metric, Closure $consume): array
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'pgsql' || $connection->transactionLevel() !== 0
            || $connection->getPdo()->inTransaction() || $owner->getConnection() !== $connection
            || (new FinancialDocument())->getConnection() !== $connection
            || (new Asset())->getConnection() !== $connection
            || (new User())->getConnection() !== $connection) {
            throw new LogicException('Locked monthly evidence requires the owning PostgreSQL connection without an outer transaction.');
        }

        // Exactly one outer attempt. The canonical monthly read acquires
        // document -> owner -> account locks in its nested transaction; PG
        // retains those locks after releasing the savepoint until outer commit.
        return $connection->transaction(function () use ($connection, $owner, $assetIds, $month, $currency,
            $scale, $metric, $consume): array {
            if ($connection->selectOne('SHOW transaction_isolation')->transaction_isolation !== 'read committed') {
                throw new LogicException('Locked monthly evidence requires READ COMMITTED isolation.');
            }
            $evidence = $this->monthlyActual($owner, $assetIds, $month, $currency, $scale, $metric);
            $result = $consume($evidence);
            if ($connection->transactionLevel() !== 1 || ! $connection->getPdo()->inTransaction() || ! is_array($result)) {
                throw new LogicException('Invalid locked monthly evidence consumer contract.');
            }

            return $result;
        }, 1);
    }
}
