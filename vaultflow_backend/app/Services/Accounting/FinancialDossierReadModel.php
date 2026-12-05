<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Reconciliation\DateRange;
use App\Data\Reconciliation\MinorAmount;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/** P3 -> P5 internal read boundary. Not an immutable export or a public endpoint. */
final class FinancialDossierReadModel
{
    public function __construct(
        private readonly FinancialAnalyticsService $analytics,
        private readonly SavingsMeasurementService $savings,
        private readonly CashFlowClassificationService $flows,
    ) {}

    /** @param list<string> $assetIds Explicit owned scope; never a default account universe. */
    public function read(User $owner, array $assetIds, string $month, string $firstMonth, string $lastMonth,
        int $maxCompleteMonths, string $currency, int $scale, ?MinorAmount $declaredEstimate = null): array
    {
        $range = FinancialAnalyticsService::monthRange($month);
        $first = FinancialAnalyticsService::monthRange($firstMonth);
        $last = FinancialAnalyticsService::monthRange($lastMonth);
        if ($range->start < $first->start || $range->start > $last->start) {
            throw ValidationException::withMessages(['month' => 'Selected month must be within the explicit sample window.']);
        }

        return $this->analytics->withScope($owner, $assetIds, function (array $ids) use (
            $owner, $month, $range, $firstMonth, $lastMonth, $maxCompleteMonths, $currency, $scale, $declaredEstimate
        ): array {
            // Validate and obtain the bounded measurement first. Do not calculate totals here.
            $sample = $this->savings->measure($owner, $ids, $firstMonth, $lastMonth, $maxCompleteMonths, $currency, $scale, $declaredEstimate);
            $actual = $this->analytics->actualMonth($owner, $ids, $month, $currency, $scale);
            $observations = [];
            foreach ($ids as $id) {
                $flow = $this->flows->forAccount($owner, $id, $range);
                $observations[] = [
                    'asset_id' => $id,
                    'denominations' => $flow['denominations'],
                    'legacy_evidence' => $flow['legacy_evidence'],
                    'basis' => $flow['basis'],
                    'complete_external_totals' => null,
                    'posting_authority' => false,
                ];
            }

            return $this->scalar([
                'contract' => 'p3_financial_dossier_read',
                'contract_version' => 1,
                'basis' => 'current_scoped_evidence',
                'required_asset_ids' => $ids,
                'currency' => $currency,
                'scale' => $scale,
                'scope_is_owner_wide' => false,
                'selected_month' => $actual,
                'savings_measurement' => $sample,
                'selected_month_observations' => $observations,
                'net_worth' => null,
                'net_worth_status' => 'not_supported_by_contract',
                'immutable_snapshot' => false,
                'posting_authority' => false,
                'observed_at' => now()->toIso8601String(),
            ]);
        });
    }

    /** Serialize interval value objects without coercing exact monetary strings. */
    private function scalar(mixed $value): mixed
    {
        if ($value instanceof DateRange) {
            return ['start' => $value->start, 'end' => $value->end];
        }
        if (is_array($value)) {
            return array_map(fn (mixed $item): mixed => $this->scalar($item), $value);
        }
        if ($value === null || is_string($value) || is_int($value) || is_bool($value)) {
            return $value;
        }

        // Do not silently publish floats or unexpected objects from producer contracts.
        throw new \LogicException('Unexpected financial dossier value type.');
    }
}
