<?php

declare(strict_types=1);

namespace App\Data\Documents;

final readonly class StatementMovement
{
    public function __construct(
        public string $bookingDate,
        public ?string $valueDate,
        public int $amountMinor,
        public string $currency,
        public string $description,
        public int $page,
        public int $row,
        public ?int $runningBalanceMinor = null,
        public ?string $reference = null,
        public ?string $kind = null,
        public ?string $instrumentId = null,
        public ?string $quantity = null,
        public ?string $tradeAction = null,
        public array $sourceRows = [],
    ) {}
}
