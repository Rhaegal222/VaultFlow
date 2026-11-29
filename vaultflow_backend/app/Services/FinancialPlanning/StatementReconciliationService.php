<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning;

use App\Data\Reconciliation\MinorAmount;
use App\Data\Reconciliation\TransferLeg;
use App\Enums\ReconciliationStatus;
use App\Services\Reconciliation\TransferMatchingPolicy;
use InvalidArgumentException;

/** Pure legacy cents calculator for a caller-provided owned-account scope.
 * Not an authorization or persisted reconciliation service.
 */
final class StatementReconciliationService
{
    public function __construct(private TransferMatchingPolicy $policy = new TransferMatchingPolicy()) {}

    /** @param list<array{id:string,account_id:string,booked_on:string,amount_cents:int,currency:string,kind?:string}> $transactions
     * @param list<string> $ownedAccountIds
     */
    public function reconcile(array $transactions, array $ownedAccountIds): array
    {
        if (count(array_unique($ownedAccountIds)) !== count($ownedAccountIds)
            || count($transactions) > TransferMatchingPolicy::MAX_LEGS) {
            throw new InvalidArgumentException('Invalid account scope or transaction limit.');
        }
        $owned = array_fill_keys($ownedAccountIds, true);
        $rows = $legs = $keys = [];
        foreach ($transactions as $entry) {
            $id = $entry['id'] ?? null;
            $account = $entry['account_id'] ?? null;
            $amount = $entry['amount_cents'] ?? null;
            $date = $entry['booked_on'] ?? null;
            $currency = $entry['currency'] ?? null;
            $kind = $entry['kind'] ?? 'unclassified';
            if (! is_string($id) || $id === '' || ! is_string($account) || ! isset($owned[$account])
                || ! is_int($amount) || ! is_string($date) || ! is_string($currency) || ! is_string($kind)) {
                throw new InvalidArgumentException('Invalid normalized transaction or unknown owned account.');
            }
            $key = json_encode([$account, $id], JSON_THROW_ON_ERROR);
            if (isset($keys[$key])) {
                throw new InvalidArgumentException('Duplicate transaction account/id pair.');
            }
            $keys[$key] = count($rows);
            // This compatibility adapter has no persisted owner. Its scope is the caller's
            // pre-authorized list; canonical staging/persistence must supply the actual owner.
            $legs[] = new TransferLeg(1, $key, $account, $date, new MinorAmount($amount, $currency, 2),
                in_array($kind, ['unclassified', 'transfer', 'internal_transfer'], true));
            $rows[] = [
                'id' => $id,
                'account_id' => $account,
                'booked_on' => $date,
                'amount_cents' => $amount,
                'currency' => $currency,
                'kind' => $kind,
                'classification' => 'unclassified',
                'matched_transfer_id' => null,
                'matched_transfer_account_id' => null,
            ];
        }

        $decisions = $this->policy->evaluate(1, $legs);
        $totals = [];
        $transfers = $review = $special = 0;
        foreach ($keys as $key => $i) {
            $decision = $decisions[$key];
            $row = &$rows[$i];
            $currency = $row['currency'];
            $totals[$currency] ??= ['external_income_cents' => 0, 'external_expenses_cents' => 0, 'external_net_cash_flow_cents' => 0];
            $row['reconciliation_status'] = $decision->status->value;
            if ($decision->status === ReconciliationStatus::Reconciled) {
                $other = $rows[$keys[$decision->matchedId]];
                $row['classification'] = 'internal_transfer';
                $row['matched_transfer_id'] = $other['id'];
                $row['matched_transfer_account_id'] = $other['account_id'];
                $transfers++;
            } elseif (in_array($decision->status, [ReconciliationStatus::Ambiguous, ReconciliationStatus::RequiresReview], true)) {
                $row['classification'] = 'requires_review';
                $review++;
            } elseif (in_array($row['kind'], ['transfer', 'internal_transfer'], true)) {
                // A declared transfer without its counterpart is unresolved, not income/expense.
                $row['classification'] = 'requires_review';
                $row['reconciliation_status'] = ReconciliationStatus::RequiresReview->value;
                $review++;
            } elseif (in_array($row['kind'], ['loan_to_third_party', 'loan_repayment', 'investment_trade', 'cash_withdrawal'], true)) {
                $row['classification'] = $row['kind'];
                $special++;
            } else {
                $amount = $row['amount_cents'];
                $row['classification'] = $amount > 0 ? 'income' : 'expense';
                $totals[$currency]['external_income_cents'] += max(0, $amount);
                $totals[$currency]['external_expenses_cents'] += max(0, -$amount);
                $totals[$currency]['external_net_cash_flow_cents'] += $amount;
            }
            unset($row);
        }
        ksort($totals);
        $summary = count($totals) === 1 ? reset($totals) : [
            'external_income_cents' => $totals === [] ? 0 : null,
            'external_expenses_cents' => $totals === [] ? 0 : null,
            'external_net_cash_flow_cents' => $totals === [] ? 0 : null,
        ];

        return [
            'transactions' => $rows,
            'basis' => 'caller_scoped_simulation',
            'posting_authority' => false,
            'transfer_policy' => ['algorithm_version' => TransferMatchingPolicy::VERSION, 'window_days' => $this->policy->windowDays()],
            'summary' => $summary + [
                'by_currency' => $totals,
                'coverage_known' => false,
                'matched_transfer_entries' => $transfers,
                'unreviewed_special_entries' => $special,
                'unreviewed_transfer_entries' => $review,
            ],
        ];
    }
}
