<?php

namespace App\Services\FinancialPlanning;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Deterministic reconciliation of normalized bank transactions.
 *
 * The caller must provide stable account identifiers for accounts owned by
 * the same person. This service never infers ownership from an IBAN/name.
 * Raw statement files and personal data are intentionally outside this layer.
 */
final class StatementReconciliationService
{
    /**
     * @param array<int, array{id:string,account_id:string,booked_on:string,amount_cents:int,currency:string,kind?:string}> $transactions
     * @param list<string> $ownedAccountIds
     * @return array{transactions:array,summary:array}
     */
    public function reconcile(array $transactions, array $ownedAccountIds): array
    {
        if (count(array_unique($ownedAccountIds)) !== count($ownedAccountIds)) {
            throw new InvalidArgumentException('Duplicate owned account identifier');
        }
        $owned = array_fill_keys($ownedAccountIds, true);
        $seen = [];
        $rows = [];
        foreach ($transactions as $entry) {
            $id = $entry['id'] ?? null;
            $account = $entry['account_id'] ?? null;
            $amount = $entry['amount_cents'] ?? null;
            $date = $entry['booked_on'] ?? null;
            $currency = $entry['currency'] ?? null;
            if (!is_string($id) || $id === '' || !is_string($account) || !isset($owned[$account])
                || !is_int($amount) || $amount === 0 || !is_string($date) || !is_string($currency)
                || !preg_match('/^[A-Z]{3}$/D', $currency)) {
                throw new InvalidArgumentException('Invalid normalized transaction or unknown owned account');
            }
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
                throw new InvalidArgumentException('Invalid booking date');
            }
            $key = $account . "\0" . $id;
            if (isset($seen[$key])) {
                throw new InvalidArgumentException('Duplicate transaction account/id pair');
            }
            $seen[$key] = true;
            $rows[] = [
                'id' => $id,
                'account_id' => $account,
                'booked_on' => $date,
                'amount_cents' => $amount,
                'currency' => $currency,
                'kind' => $entry['kind'] ?? 'unclassified',
                'classification' => 'unclassified',
                'matched_transfer_id' => null,
            ];
        }

        // A transfer is confirmed ONLY when exactly one reciprocal candidate
        // exists on both sides. Ambiguous pairs are left for manual review.
        $candidateMap = [];
        foreach ($rows as $i => $row) {
            $candidateMap[$i] = [];
            foreach ($rows as $j => $other) {
                if ($i === $j || $row['account_id'] === $other['account_id']
                    || $row['currency'] !== $other['currency']
                    || $row['amount_cents'] !== -$other['amount_cents']) {
                    continue;
                }
                $distance = abs((new DateTimeImmutable($row['booked_on']))
                    ->diff(new DateTimeImmutable($other['booked_on']))->days);
                if ($distance <= 3) {
                    $candidateMap[$i][] = $j;
                }
            }
        }
        foreach ($rows as $i => &$row) {
            if (count($candidateMap[$i]) !== 1) {
                continue;
            }
            $j = $candidateMap[$i][0];
            if (count($candidateMap[$j]) !== 1 || $candidateMap[$j][0] !== $i) {
                continue;
            }
            $row['classification'] = 'internal_transfer';
            $row['matched_transfer_id'] = $rows[$j]['id'];
        }
        unset($row);

        $income = 0;
        $expenses = 0;
        $netExternal = 0;
        $transfers = 0;
        foreach ($rows as &$row) {
            if ($row['classification'] === 'internal_transfer') {
                $transfers++;
                continue;
            }
            // Explicit receivable/disbursement movements are NOT consumption.
            if (in_array($row['kind'], ['loan_to_third_party', 'loan_repayment', 'investment_trade', 'cash_withdrawal'], true)) {
                $row['classification'] = $row['kind'];
                continue;
            }
            $row['classification'] = $row['amount_cents'] > 0 ? 'income' : 'expense';
            if ($row['amount_cents'] > 0) {
                $income += $row['amount_cents'];
            } else {
                $expenses += -$row['amount_cents'];
            }
            $netExternal += $row['amount_cents'];
        }
        unset($row);

        return [
            'transactions' => $rows,
            'summary' => [
                'external_income_cents' => $income,
                'external_expenses_cents' => $expenses,
                'external_net_cash_flow_cents' => $netExternal,
                'matched_transfer_entries' => $transfers,
                'unreviewed_special_entries' => count(array_filter(
                    $rows,
                    static fn (array $r): bool => in_array($r['classification'], [
                        'loan_to_third_party', 'loan_repayment', 'investment_trade', 'cash_withdrawal'
                    ], true)
                )),
            ],
        ];
    }
}
