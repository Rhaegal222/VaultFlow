<?php

declare(strict_types=1);

namespace App\Data\Reconciliation;

use App\Services\Documents\ExactMoney;
use InvalidArgumentException;

/** Prequalified snapshot from an internal evidence adapter; coverage and payroll are independent. */
final readonly class SalaryReconciliationInput
{
    public function __construct(
        public string $obligationId,
        public ExpectedSalaryObligation $obligation,
        public ?MinorAmount $confirmedPayrollNet,
        public string $coverageStatus,
    ) {
        if (trim($obligationId) === '' || ! in_array($coverageStatus, ['unknown', 'unobserved', 'partial', 'complete'], true)
            || ($confirmedPayrollNet !== null && ($confirmedPayrollNet->minor < 0 || $confirmedPayrollNet->minor > ExactMoney::MAX_MINOR))
            || ($obligation->expectedNet !== null && $obligation->expectedNet->minor > ExactMoney::MAX_MINOR)) {
            throw new InvalidArgumentException('Invalid salary reconciliation input.');
        }
    }
}
