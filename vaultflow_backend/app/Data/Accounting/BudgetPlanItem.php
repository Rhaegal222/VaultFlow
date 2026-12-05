<?php

declare(strict_types=1);

namespace App\Data\Accounting;

use App\Data\Reconciliation\MinorAmount;
use App\Enums\RecurrenceFrequency;

/** One declared obligation; group identity is planning-only, not a canonical posting category. */
final readonly class BudgetPlanItem
{
    public function __construct(
        public string $obligationId,
        public string $groupId,
        public MinorAmount $amount,
        public RecurrenceFrequency $frequency,
    ) {}
}
