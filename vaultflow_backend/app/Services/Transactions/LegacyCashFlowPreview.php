<?php

declare(strict_types=1);

namespace App\Services\Transactions;

use App\Data\Reconciliation\DateRange;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Documents\ExactMoney;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** Bounded current legacy evidence preview. Not a ledger or a complete cash-flow report. */
final class LegacyCashFlowPreview
{
    private const MAX_ROWS = 10000;

    public function preview(User $owner, string $start, string $end): array
    {
        try {
            $range = new DateRange($start, $end);
        } catch (InvalidArgumentException) {
            $this->fail();
        }

        return DB::transaction(function () use ($owner, $range): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $rows = Transaction::query()->where('user_id', $owner->getKey())
                ->whereBetween('date', [$range->start, $range->end])
                ->orderBy('id')->limit(self::MAX_ROWS + 1)->lockForUpdate()->get();
            if ($rows->count() > self::MAX_ROWS) {
                $this->fail();
            }
            $ids = $rows->pluck('id');
            // Include inbound references outside the requested period. Never expose their IDs.
            $inbound = Transaction::query()->whereIn('matched_transfer_id', $ids)
                ->distinct()->pluck('matched_transfer_id')->flip();
            $held = DB::table('legacy_transfer_quarantine')->where('user_id', $owner->getKey())
                ->whereIn('movement_id', $ids)->pluck('movement_id')->flip();
            $counts = ['unresolved_transfer' => 0, 'legacy_transfer_flag' => 0,
                'unqualified_money' => 0, 'other' => 0, 'external_candidate' => 0];
            $totals = ['income_minor' => 0, 'expense_minor' => 0, 'net_minor' => 0];
            $categories = [];
            foreach ($rows as $row) {
                // Flag history is never independent proof of a canonical transfer.
                if (isset($held[$row->id]) || $row->matched_transfer_id !== null
                    || isset($inbound[$row->id]) || $row->type === 'TRANSFER') {
                    $counts['unresolved_transfer']++;
                    continue;
                }
                if ($row->is_internal_transfer) {
                    $counts['legacy_transfer_flag']++;
                    continue;
                }
                if (! in_array($row->type, ['INCOME', 'EXPENSE'], true)) {
                    $counts['other']++;
                    continue;
                }
                try {
                    if ($row->currency !== 'EUR') {
                        throw new InvalidArgumentException('Unsupported declared currency.');
                    }
                    $minor = ExactMoney::parse((string) $row->amount, '.');
                    if ($minor < 0) {
                        throw new InvalidArgumentException('Unsupported legacy amount sign.');
                    }
                } catch (InvalidArgumentException) {
                    $counts['unqualified_money']++;
                    continue;
                }
                $counts['external_candidate']++;
                $side = $row->type === 'INCOME' ? 'income_minor' : 'expense_minor';
                $totals[$side] += $minor;
                $category = $row->category_id ?? 'altro';
                // Prefix avoids PHP numeric-string array key coercion.
                $key = 'category:'.$category;
                $categories[$key] ??= ['category_id' => $category, 'count' => 0, 'income_minor' => 0, 'expense_minor' => 0];
                $categories[$key]['count']++;
                $categories[$key][$side] += $minor;
            }
            ksort($categories, SORT_STRING);
            $totals['net_minor'] = $totals['income_minor'] - $totals['expense_minor'];
            return [
                'basis' => 'current_legacy_evidence_preview',
                'period' => ['start' => $range->start, 'end' => $range->end],
                'currency' => 'EUR', 'scale' => 2, 'row_count' => $rows->count(),
                'counts' => $counts, 'external_candidate_totals' => $totals,
                'external_candidate_categories' => array_values($categories),
                'complete_external_totals' => null, 'coverage_known' => false,
                'qualified' => false, 'posting_authority' => false,
                'observed_at' => now()->toIso8601String(),
            ];
        }, 3);
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['period' => 'A valid bounded legacy preview interval is required.']);
    }
}
