<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\DateRange;
use App\Models\User;

/** Current evidence coverage, not payment absence or ledger completeness. */
final class StatementCompletenessService
{
    /** @param list<string>|null $requiredAccountIds null means unknown required scope. */
    public function evaluate(User $owner, DateRange $range, ?array $requiredAccountIds): array
    {
        if ($requiredAccountIds === null || $requiredAccountIds === []) {
            return [
                'requested' => $range, 'scope_known' => false, 'accounts' => [],
                'source_status' => 'unknown', 'resolved_status' => 'unknown', 'posted_status' => null,
            ];
        }
        $projection = (new CanonicalStatementMovements())->forAccounts($owner, $requiredAccountIds);
        $ids = array_map('strtolower', $requiredAccountIds);
        sort($ids, SORT_STRING);
        $coverage = new CurrentStatementCoverage();
        $accounts = [];
        $source = $resolved = [];
        foreach ($ids as $id) {
            $account = $coverage->fromProjection($projection, $id, $range);
            $accounts[$id] = $account;
            $source[] = $account['source']['status'];
            // Even complete union is insufficient when a competing unresolved
            // statement intersects the requested period.
            $resolved[] = $account['resolved_evidence']['status'] === 'complete'
                && $account['review_required']['covered'] !== [] ? 'partial' : $account['resolved_evidence']['status'];
        }

        return [
            'requested' => $range, 'scope_known' => true, 'accounts' => $accounts,
            'source_status' => $this->aggregate($source),
            'resolved_status' => $this->aggregate($resolved),
            'posted_status' => null,
        ];
    }

    private function aggregate(array $states): string
    {
        if (count(array_filter($states, fn ($state) => $state === 'complete')) === count($states)) {
            return 'complete';
        }
        if (count(array_filter($states, fn ($state) => $state === 'unobserved')) === count($states)) {
            return 'unobserved';
        }

        return 'partial';
    }

}
