<?php

declare(strict_types=1);

namespace App\Data\Reconciliation;

final readonly class StatementImportReceipt
{
    public function __construct(
        public string $id,
        public int $rowCount,
        public string $status,
        public bool $replayed,
    ) {}
}
