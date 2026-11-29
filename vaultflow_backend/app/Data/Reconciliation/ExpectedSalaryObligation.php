<?php

declare(strict_types=1);

namespace App\Data\Reconciliation;

use InvalidArgumentException;

/** G-01: an expected obligation is neither a payslip nor a receipt. */
final readonly class ExpectedSalaryObligation
{
    public function __construct(
        public int $ownerId,
        public string $employmentId,
        public string $employerId,
        public string $competenceMonth,
        public string $paymentKind,
        public ?MinorAmount $expectedNet,
        public ?string $dueDate,
        public EvidenceReference $evidence,
    ) {
        if ($ownerId !== $evidence->ownerId || trim($employmentId) === '' || trim($employerId) === ''
            || trim($paymentKind) === '' || ! preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $competenceMonth)
            || ($expectedNet !== null && $expectedNet->minor < 0)) {
            throw new InvalidArgumentException('Invalid salary obligation.');
        }
        if ($dueDate !== null) {
            DateRange::date($dueDate);
        }
    }
}
