<?php

declare(strict_types=1);

namespace App\Data\Fiscal;

use App\Data\Reconciliation\MinorAmount;
use InvalidArgumentException;

final readonly class FiscalResult
{
    public FiscalCostAssessment $costAssessment;

    /** @param list<string> $limitations */
    public function __construct(
        public FiscalQuote $quote,
        public FiscalStatus $status,
        public ?MinorAmount $tax,
        public ?string $ruleId,
        public ?string $ruleVersion,
        public ?string $sourceReference,
        public array $limitations,
        ?array $requiredCostKeys = null,
    ) {
        $this->costAssessment = FiscalCostAssessment::assess($quote, $requiredCostKeys);
        if ($status === FiscalStatus::Verified) {
            throw new InvalidArgumentException('Verified fiscal production is not supported by this candidate contract.');
        }
        if (($status === FiscalStatus::Estimated) !== ($tax !== null)
            || ($tax !== null && ($tax->minor < 0 || $tax->currency !== $quote->currency || $tax->scale !== $quote->scale))) {
            throw new InvalidArgumentException('Inconsistent fiscal result.');
        }
        if ($tax !== null && ($ruleId === null || $ruleVersion === null || $sourceReference === null)) {
            throw new InvalidArgumentException('Estimated result requires rule provenance.');
        }
    }

    /** Candidate v1 never qualifies: verification and consumer integration remain separate gates. */
    public function usableForQualification(): bool
    {
        return false;
    }
}
