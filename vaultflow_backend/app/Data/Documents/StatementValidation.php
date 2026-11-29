<?php

declare(strict_types=1);

namespace App\Data\Documents;

final readonly class StatementValidation
{
    /** @param list<string> $errors @param list<string> $missingEvidence */
    public function __construct(
        public array $errors,
        public array $missingEvidence,
        public ?int $computedClosingMinor,
        public int $computedCreditsMinor,
        public int $computedDebitsMinor,
    ) {}

    public function balances(): bool
    {
        return $this->errors === [] && $this->missingEvidence === [];
    }
}
