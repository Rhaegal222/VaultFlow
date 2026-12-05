<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** Internal configuration projection only. No writer or funding authority. */
final class FundConfigurationRegistry
{
    public function effective(User $owner, string $fundId, string $month): ?array
    {
        if (! Str::isUuid($fundId) || strtolower($fundId) !== $fundId) {
            throw new InvalidArgumentException('Invalid fund identity.');
        }
        $date = FinancialAnalyticsService::monthRange($month)->start;
        $row = DB::table('fund_configuration_versions')->where('user_id', $owner->getKey())
            ->where('fund_id', $fundId)->where('effective_month', '<=', $date)
            ->orderByDesc('version')->first();
        if ($row === null) {
            return null;
        }

        return [
            'contract' => 'fund_configuration_v1', 'fund_id' => $row->fund_id,
            'version' => (int) $row->version, 'effective_month' => substr($row->effective_month, 0, 7),
            'status' => $row->status, 'mode' => $row->mode, 'source_asset_id' => $row->source_asset_id,
            'destination_asset_id' => $row->destination_asset_id, 'currency' => $row->currency,
            'scale' => (int) $row->currency_scale, 'target_minor' => (string) $row->target_minor,
            'recorded_at' => $row->recorded_at, 'actual_allocated_minor' => null,
            'available_liquidity_minor' => null, 'posting_authority' => false, 'reservation_authority' => false,
        ];
    }
}
