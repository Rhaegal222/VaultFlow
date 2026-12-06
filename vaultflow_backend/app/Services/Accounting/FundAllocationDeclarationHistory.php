<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Illuminate\Validation\ValidationException;

/** Historical declarations only: neither an actual allocation nor a reservation. */
final class FundAllocationDeclarationHistory
{
    public function summarize(User $owner, string $fundId, string $month): ?array
    {
        $this->uuid($fundId);
        $date = FinancialAnalyticsService::monthRange($month)->start;
        $row = DB::table('fund_allocation_periods as p')
            ->join('fund_configuration_versions as c', function ($join): void {
                $join->on('c.user_id', '=', 'p.user_id')->on('c.fund_id', '=', 'p.fund_id')
                    ->on('c.version', '=', 'p.configuration_version');
            })
            ->leftJoin('fund_allocation_declarations as d', function ($join): void {
                $join->on('d.user_id', '=', 'p.user_id')->on('d.fund_id', '=', 'p.fund_id')
                    ->on('d.period_month', '=', 'p.period_month');
            })
            ->where('p.user_id', $owner->getKey())->where('p.fund_id', $fundId)->where('p.period_month', $date)
            ->groupBy('p.configuration_version', 'c.mode', 'c.currency', 'c.currency_scale', 'c.target_minor')
            ->selectRaw('p.configuration_version, c.mode, c.currency, c.currency_scale, c.target_minor,
                COUNT(d.operation_id) AS entry_count, COALESCE(SUM(d.amount_minor::numeric), 0)::text AS total_minor')
            ->first();
        if ($row === null) {
            return null;
        }
        return [
            'contract' => 'fund_allocation_declaration_history_v1', 'fund_id' => $fundId, 'month' => $month,
            'configuration_version' => (int) $row->configuration_version, 'mode' => $row->mode,
            'currency' => $row->currency, 'scale' => (int) $row->currency_scale,
            'target_minor' => (string) $row->target_minor, 'entry_count' => (string) $row->entry_count,
            'recorded_declaration_total_minor' => $row->total_minor,
            'actual_allocated_minor' => null, 'available_liquidity_minor' => null,
            'posting_authority' => false, 'reservation_authority' => false, 'retry_authority' => false,
        ];
    }

    /** Exact historical identity check, never a current authorization or automatic retry grant. */
    public function inspect(User $owner, string $operationId, string $fundId, string $month,
        int $configurationVersion, string $amountMinor): ?array
    {
        $this->uuid($operationId);
        $this->uuid($fundId);
        $date = FinancialAnalyticsService::monthRange($month)->start;
        if ($configurationVersion < 1 || $configurationVersion > 2147483647
            || ! preg_match('/^[1-9][0-9]{0,18}$/D', $amountMinor)
            || bccomp($amountMinor, (string) PHP_INT_MAX, 0) > 0) {
            throw new InvalidArgumentException('Invalid allocation declaration identity.');
        }
        $row = DB::table('fund_allocation_declarations as d')
            ->join('fund_allocation_periods as p', function ($join): void {
                $join->on('p.user_id', '=', 'd.user_id')->on('p.fund_id', '=', 'd.fund_id')
                    ->on('p.period_month', '=', 'd.period_month');
            })
            ->where('d.user_id', $owner->getKey())->where('d.operation_id', $operationId)
            ->first(['d.fund_id', 'd.period_month', 'd.amount_minor', 'p.configuration_version']);
        if ($row === null) {
            return null;
        }
        if ($row->fund_id !== $fundId || $row->period_month !== $date
            || (int) $row->configuration_version !== $configurationVersion || (string) $row->amount_minor !== $amountMinor) {
            throw ValidationException::withMessages(['fund' => 'Allocation declaration identity conflicts.']);
        }
        return ['operation_id' => $operationId, 'fund_id' => $fundId, 'month' => $month,
            'configuration_version' => $configurationVersion, 'amount_minor' => $amountMinor,
            'historical_match' => true, 'posting_authority' => false, 'reservation_authority' => false,
            'retry_authority' => false];
    }

    private function uuid(string $id): void
    {
        if (! Str::isUuid($id) || strtolower($id) !== $id) {
            throw new InvalidArgumentException('Invalid allocation identity.');
        }
    }
}
