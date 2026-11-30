<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Models\User;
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
}
