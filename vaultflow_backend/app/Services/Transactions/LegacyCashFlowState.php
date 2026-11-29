<?php

declare(strict_types=1);

namespace App\Services\Transactions;

use App\Services\Documents\ExactMoney;

/** Shared SQL expression for the current legacy read model; never accounting authority. */
final class LegacyCashFlowState
{
    // Fixed SQL, with no caller-supplied values. Inbound evidence is intentionally
    // checked across the entire table, including anomalous cross-owner references.
    public const UNRESOLVED = "(transactions.matched_transfer_id IS NOT NULL
        OR transactions.type = 'TRANSFER'
        OR EXISTS (SELECT 1 FROM transactions AS inbound WHERE inbound.matched_transfer_id = transactions.id)
        OR EXISTS (SELECT 1 FROM legacy_transfer_quarantine AS held
            WHERE held.movement_id = transactions.id AND held.user_id = transactions.user_id))";

    public const TRANSFER_EVIDENCE = '('.self::UNRESOLVED.' OR transactions.is_internal_transfer)';

    public static function expression(): string
    {
        // The persisted legacy column is decimal(15,2). Use the same exact
        // magnitude limit as ExactMoney, without a floating-point conversion.
        $limit = intdiv(ExactMoney::MAX_MINOR, 100).'.'.str_pad((string) (ExactMoney::MAX_MINOR % 100), 2, '0', STR_PAD_LEFT);

        return "CASE
            WHEN ".self::UNRESOLVED." THEN 'unresolved_transfer'
            WHEN transactions.is_internal_transfer THEN 'legacy_transfer_flag'
            WHEN transactions.type NOT IN ('INCOME', 'EXPENSE') THEN 'other'
            WHEN transactions.currency IS DISTINCT FROM 'EUR' OR transactions.amount < 0 OR transactions.amount > ".$limit." THEN 'unqualified_money'
            ELSE 'external_candidate' END";
    }
}
