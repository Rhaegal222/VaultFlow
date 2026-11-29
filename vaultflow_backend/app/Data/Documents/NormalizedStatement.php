<?php

declare(strict_types=1);

namespace App\Data\Documents;

final readonly class NormalizedStatement
{
    /** @param list<StatementMovement> $movements */
    public function __construct(
        public string $currency,
        public ?string $periodStart,
        public ?string $periodEnd,
        public ?int $openingMinor,
        public ?int $closingMinor,
        public ?int $declaredCreditsMinor,
        public ?int $declaredDebitsMinor,
        public array $movements,
    ) {}
}
