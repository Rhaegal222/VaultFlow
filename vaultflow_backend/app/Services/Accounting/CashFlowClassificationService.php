<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Reconciliation\DateRange;
use App\Models\Asset;
use App\Models\FinancialDocument;
use App\Models\User;
use App\Services\Reconciliation\CanonicalStatementMovements;
use App\Services\Reconciliation\CurrentStatementCoverage;
use App\Services\Reconciliation\CurrentTransferDecision;
use App\Services\Transactions\LegacyCashFlowState;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** C74 / DOC-06 / LMF-07: current, account-scoped observed cash, not final economic totals. */
final class CashFlowClassificationService
{
    public function forAccount(User $owner, string $assetId, DateRange $range): array
    {
        return DB::transaction(function () use ($owner, $assetId, $range): array {
            $ownerId = (int) $owner->getKey();
            $bank = DB::table('statement_imports')->where('user_id', $ownerId)->select('financial_document_id');
        $payroll = DB::table('salary_payroll_links')->where('user_id', $ownerId)->select('financial_document_id');
        $scope = DB::query()->fromSub($bank->union($payroll), 'sources')->orderBy('financial_document_id');
            $docs = (clone $scope)->limit(10001)->pluck('financial_document_id')->all();
            if (count($docs) > 10000) {
                $this->fail();
            }
            $locked = FinancialDocument::query()->where('user_id', $ownerId)->whereIn('id', $docs)
                ->orderBy('id')->lockForUpdate()->pluck('id')->all();
            User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            if ($docs !== $locked || $docs !== (clone $scope)->limit(10001)->pluck('financial_document_id')->all()) {
                $this->fail();
            }
            Asset::query()->where('user_id', $ownerId)->whereKey($assetId)->firstOrFail();
            $projection = (new CanonicalStatementMovements())->forOwner($owner);
            $coverage = (new CurrentStatementCoverage())->fromProjection($projection, $assetId, $range);
            $entries = DB::table('ledger_entries as e')->join('ledger_postings as p', 'p.id', '=', 'e.posting_id')
                ->where('e.user_id', $ownerId)->where('e.asset_id', $assetId)
                ->whereBetween('e.booked_on', [$range->start, $range->end])
                ->where('e.kind', '<>', 'opening')->orderBy('e.posting_id')->limit(10001)
                ->get(['e.*', 'p.provenance', 'p.source_kind', 'p.reconciliation_id', 'p.canonical_movement_id', 'p.operation_key', 'p.payload_digest']);
            if ($entries->count() > 10000) {
                $this->fail();
            }
            $movements = array_filter($projection['movements'], fn (array $m) => $m['asset_id'] === $assetId
                && $m['booking_date'] >= $range->start && $m['booking_date'] <= $range->end);
            $matched = $groups = $decisions = [];
            foreach ($entries as $e) {
                $bucket = 'unclassified_posted';
                if ($e->kind === 'reversal') {
                    $bucket = 'accounting_correction';
                } elseif ($e->kind === 'transfer' && $e->provenance === 'manual_declared') {
                    // Both legs are owned ledger accounts, but this is not a P2 documentary confirmation.
                    $bucket = 'manual_internal_transfer';
                } elseif (in_array($e->provenance, ['p2_standalone', 'p2_reconciled'], true)) {
                    $links = DB::table('ledger_posting_sources')->where('user_id', $ownerId)
                        ->where('posting_id', $e->posting_id)->limit(10001)->get();
                    if ($links->count() > 10000) {
                        $this->fail();
                    }
                    $valid = $links->isNotEmpty() && $projection['unresolved_import_ids'] === []
                        && ! DB::table('ledger_invalidated_sources')->where('posting_id', $e->posting_id)->exists();
                    $own = [];
                    foreach ($links as $link) {
                        $m = $projection['movements'][$link->canonical_row_id] ?? null;
                        if ($m === null || ! in_array($link->source_row_id, $m['source_ids'], true)) {
                            $valid = false;
                            continue;
                        }
                        if ($m['asset_id'] === $assetId && $m['booking_date'] === $e->booked_on
                            && $m['amount_minor'] === (int) $e->delta_minor && $m['currency'] === $e->currency
                            && $m['currency_scale'] === (int) $e->currency_scale) {
                            $own[$m['id']] = true;
                        }
                    }
                    // Verify the whole posting group, including aliases on the opposite account.
                    // A current canonical row already linked to a posting stays separate from unposted evidence,
                    // even when that posting requires review.
                    foreach ($links->groupBy('canonical_row_id') as $id => $groupLinks) {
                        $actual = $groupLinks->pluck('source_row_id')->sort(SORT_STRING)->values()->all();
                        $expected = $projection['movements'][$id]['source_ids'] ?? [];
                        sort($expected, SORT_STRING);
                        if ($actual !== $expected) {
                            $valid = false;
                        }
                    }
                    foreach (array_keys($own) as $id) {
                        $matched[$id] = true;
                    }
                    $valid = $valid && count($own) === 1
                        && $links->pluck('canonical_row_id')->unique()->count() === ($e->reconciliation_id === null ? 1 : 2)
                        && ! DB::table('ledger_postings')->where('reversal_of', $e->posting_id)->exists();
                    if ($e->reconciliation_id !== null) {
                        $decisions[$e->reconciliation_id] ??= (new CurrentTransferDecision())->forDecision($owner, $e->reconciliation_id)['current_status'];
                        $bucket = $valid && $decisions[$e->reconciliation_id] === 'reconciled'
                            ? 'confirmed_internal_transfer' : 'review_required_posted';
                    } elseif ($valid) {
                        $bucket = match ($e->source_kind) {
                            'card_payment' => 'card_payment_observed',
                            'tax' => 'tax_observed',
                            'refund' => (new RefundLinkRegistry())->status($owner, $e->posting_id),
                            'salary_receipt' => (new SalaryPostingBasis())->matches($owner, $e)
                                ? 'accepted_documentary_salary_income' : 'review_required_posted',
                            default => 'unclassified_posted',
                        };
                    } else {
                        $bucket = 'review_required_posted';
                    }
                }
                if ($bucket === 'unclassified_posted' && $e->provenance === 'manual_declared'
                    && in_array($e->kind, ['deposit', 'withdrawal'], true)) {
                    $classification = DB::table('ledger_classification_revisions')->where('user_id', $ownerId)
                        ->where('posting_id', $e->posting_id)->whereIn('decision_kind', ['manual', 'accepted_ai'])
                        ->orderByDesc('version')->first();
                    if ($classification !== null) {
                        $bucket = DB::table('ledger_postings')->where('reversal_of', $e->posting_id)->exists()
                            ? 'review_required_posted'
                            : match ($classification->economic_kind) {
                                'income' => 'accepted_manual_cash_income',
                                'expense' => 'accepted_manual_cash_expense',
                                default => 'unclassified_posted',
                            };
                    }
                }
                if (in_array($bucket, ['card_payment_observed', 'tax_observed'], true)) {
                    $classification = DB::table('ledger_classification_revisions')->where('user_id', $ownerId)
                        ->where('posting_id', $e->posting_id)->whereIn('decision_kind', ['manual', 'accepted_ai'])
                        ->orderByDesc('version')->first();
                    if ($classification !== null) {
                        $bucket = $classification->evidence_digest !== $e->payload_digest
                            || ! (new DocumentaryClassificationBasis())->matches($owner, $e)
                            ? 'review_required_posted'
                            : ($classification->economic_kind === 'expense'
                                ? 'accepted_documentary_cash_expense' : 'documentary_cash_unclassified');
                    }
                }
                $this->add($groups, $e->currency, (int) $e->currency_scale, $bucket, (string) $e->delta_minor);
            }
            foreach ($movements as $id => $m) {
                if (! isset($matched[$id])) {
                    $this->add($groups, $m['currency'], $m['currency_scale'], 'unposted_evidence', (string) $m['amount_minor']);
                }
            }
            ksort($groups, SORT_STRING);
            foreach ($groups as &$group) {
                ksort($group['buckets'], SORT_STRING);
            }
            unset($group);

            // P2 owns legacy classification. These counts are never added to canonical postings.
            $legacy = DB::table('transactions')->where('user_id', $ownerId)
                ->whereBetween('date', [$range->start, $range->end])
                ->where(fn ($q) => $q->where('from_asset_id', $assetId)->orWhere('to_asset_id', $assetId))
                ->selectRaw(LegacyCashFlowState::expression().' AS state')->limit(10001)->get();
            if ($legacy->count() > 10000) {
                $this->fail();
            }
            $counts = array_fill_keys(['unresolved_transfer', 'legacy_transfer_flag', 'unqualified_money', 'other', 'external_candidate'], 0);
            foreach ($legacy as $row) {
                $counts[$row->state]++;
            }

            return [
                'contract_version' => 1, 'basis' => 'current_canonical_observation',
                'asset_id' => $assetId, 'period' => ['start' => $range->start, 'end' => $range->end],
                'coverage' => ['source' => $coverage['source'], 'resolved_evidence' => $coverage['resolved_evidence'],
                    'review_required' => $coverage['review_required'], 'posted' => null],
                'denominations' => array_values($groups),
                'legacy_evidence' => ['counts' => $counts, 'included_in_postings' => false, 'coverage_known' => false],
                'complete_external_totals' => null, 'savings_rate' => null,
                'qualified' => false, 'posting_authority' => false, 'observed_at' => now()->toIso8601String(),
            ];
        }, 3);
    }

    private function add(array &$groups, string $currency, int $scale, string $bucket, string $minor): void
    {
        $key = $currency.':'.$scale;
        $groups[$key] ??= ['currency' => $currency, 'scale' => $scale, 'buckets' => []];
        $groups[$key]['buckets'][$bucket] ??= ['count' => 0, 'credits_minor' => '0', 'debits_minor' => '0', 'net_minor' => '0'];
        $b = &$groups[$key]['buckets'][$bucket];
        $b['count']++;
        if (bccomp($minor, '0', 0) >= 0) {
            $b['credits_minor'] = bcadd($b['credits_minor'], $minor, 0);
        } else {
            $b['debits_minor'] = bcsub($b['debits_minor'], $minor, 0);
        }
        $b['net_minor'] = bcsub($b['credits_minor'], $b['debits_minor'], 0);
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['cash_flow' => 'Evidence scope changed or exceeds the supported limit.']);
    }
}
