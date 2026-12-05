<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Reconciliation\MinorAmount;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/** LMF-08: explicit sample of latest complete eligible months inside a declared window. */
final class SavingsMeasurementService
{
    public function __construct(private readonly FinancialAnalyticsService $analytics) {}

    public function measure(User $owner, array $assetIds, string $firstMonth, string $lastMonth, int $maxCompleteMonths,
        string $currency, int $scale, ?MinorAmount $declaredEstimate = null): array
    {
        $first = FinancialAnalyticsService::monthRange($firstMonth);
        $last = FinancialAnalyticsService::monthRange($lastMonth);
        $denomination = new MinorAmount(0, $currency, $scale);
        if ($first->start > $last->start || $maxCompleteMonths < 1 || $maxCompleteMonths > 120
            || ($declaredEstimate !== null && ! $denomination->compatibleWith($declaredEstimate))) {
            throw ValidationException::withMessages(['sample' => 'Invalid sample window, limit or estimate denomination.']);
        }
        $months = [];
        for ($date = \App\Data\Reconciliation\DateRange::date($last->start); $date->format('Y-m-d') >= $first->start;
            $date = $date->modify('-1 month')) {
            if (count($months) >= 120) {
                throw ValidationException::withMessages(['sample' => 'Sample window exceeds 120 months.']);
            }
            $months[] = $date->format('Y-m');
            if ($date->format('Y-m-d') === $first->start) {
                break;
            }
        }

        return $this->analytics->withScope($owner, $assetIds, function (array $ids) use ($owner, $months, $maxCompleteMonths, $currency, $scale, $declaredEstimate, $firstMonth, $lastMonth): array {
            $sample = $excluded = [];
            $sum = $income = '0';
            foreach ($months as $month) {
                $actual = $this->analytics->actualMonth($owner, $ids, $month, $currency, $scale);
                if (! $actual['qualified']) {
                    $excluded[] = ['month' => $month, 'blockers' => $actual['blockers']];
                    continue;
                }
                if (count($sample) === $maxCompleteMonths) {
                    $excluded[] = ['month' => $month, 'blockers' => ['sample_limit']];
                    continue;
                }
                $sample[] = ['month' => $month, 'actual' => $actual['actual'], 'accounts' => $actual['accounts']];
                $sum = bcadd($sum, $actual['actual']['savings_minor'], 0);
                $income = bcadd($income, $actual['actual']['income_minor'], 0);
            }
            $count = count($sample);

            return [
                'contract_version' => 1, 'currency' => $currency, 'scale' => $scale,
                'required_asset_ids' => $ids, 'scope_is_owner_wide' => false,
                'window' => ['first_month' => $firstMonth, 'last_month' => $lastMonth, 'max_complete_months' => $maxCompleteMonths],
                'sample_count' => $count, 'sample' => $sample, 'excluded' => $excluded,
                'measured_monthly_savings_minor' => $count === 0 ? null : ['numerator' => $sum, 'denominator' => (string) $count],
                'weighted_savings_rate_percent' => $count === 0 ? null : FinancialAnalyticsService::ratio($sum, $income),
                'declared_estimate_monthly_minor' => $declaredEstimate === null ? null : (string) $declaredEstimate->minor,
                'estimate_basis' => $declaredEstimate === null ? null : 'owner_declared_not_measured',
                'posting_authority' => false, 'observed_at' => now()->toIso8601String(),
            ];
        });
    }
}
