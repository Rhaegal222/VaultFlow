<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Reconciliation\MinorAmount;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * BR-07/17, CON-04/05: pure declared fund-period allocation preview.
 * Not an owned reservation registry, actual transfer, or posting authority.
 */
final class FundAllocationPreview
{
    /** A single declared fund-period aggregate with independently identified active entries. */
    public function summarize(string $fundId, string $month, MinorAmount $target, array $entries,
        bool $declaredComplete): array
    {
        $this->uuid($fundId);
        FinancialAnalyticsService::monthRange($month);
        if ($target->minor < 0 || ! array_is_list($entries) || count($entries) > 1000) {
            throw new InvalidArgumentException('Invalid declared fund scope.');
        }
        $seen = [];
        $transferred = $reserved = '0';
        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                throw new InvalidArgumentException('Invalid declared allocation entry.');
            }
            $keys = array_keys($entry);
            sort($keys, SORT_STRING);
            if ($keys !== ['amount', 'destination_asset_id', 'entry_id', 'fund_id', 'mode', 'month', 'source_asset_id']
                || $entry['fund_id'] !== $fundId || $entry['month'] !== $month
                || ! $entry['amount'] instanceof MinorAmount
                || $entry['amount']->minor <= 0 || ! $target->compatibleWith($entry['amount'])
                || ! in_array($entry['mode'], ['transfer', 'reservation'], true)) {
                throw new InvalidArgumentException('Invalid declared allocation entry.');
            }
            $id = $this->uuid($entry['entry_id']);
            $source = $this->uuid($entry['source_asset_id']);
            if (isset($seen[$id])) {
                throw new InvalidArgumentException('Duplicate allocation entry identity.');
            }
            $seen[$id] = true;
            if ($entry['mode'] === 'transfer') {
                $destination = $this->uuid($entry['destination_asset_id']);
                if ($source === $destination) {
                    throw new InvalidArgumentException('Transfer requires distinct declared accounts.');
                }
                $transferred = bcadd($transferred, (string) $entry['amount']->minor, 0);
            } else {
                // A virtual reservation is on its source account. Never
                // fabricate a destination or add a second asset to wealth.
                if ($entry['destination_asset_id'] !== null) {
                    throw new InvalidArgumentException('Reservation cannot declare a transfer destination.');
                }
                $reserved = bcadd($reserved, (string) $entry['amount']->minor, 0);
            }
        }
        $total = bcadd($transferred, $reserved, 0);

        return [
            'contract' => 'declared_fund_period_preview_v1', 'fund_id' => $fundId, 'month' => $month,
            'currency' => $target->currency, 'scale' => $target->scale,
            'target_minor' => (string) $target->minor, 'entry_count' => count($seen),
            'declared_transfer_subtotal_minor' => $transferred,
            'declared_reservation_subtotal_minor' => $reserved,
            'declared_entry_subtotal_minor' => $total,
            'declared_complete' => $declaredComplete,
            'declared_total_minor' => $declaredComplete ? $total : null,
            'declared_target_gap_minor' => $declaredComplete ? bcsub((string) $target->minor, $total, 0) : null,
            'actual_allocated_minor' => null, 'available_liquidity_minor' => null,
            'net_worth_adjustment_minor' => null, 'ownership_verified' => false,
            'posting_authority' => false, 'reservation_authority' => false,
        ];
    }

    private function uuid(mixed $value): string
    {
        if (! is_string($value) || ! Str::isUuid($value) || strtolower($value) !== $value) {
            throw new InvalidArgumentException('Explicit canonical identity required.');
        }

        return $value;
    }
}
