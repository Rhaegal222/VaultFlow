<?php

declare(strict_types=1);

namespace App\Data\Documents;

use App\Enums\FinancialDocumentType;

final readonly class DocumentClassification
{
    /** @param list<string> $candidates */
    public function __construct(
        public FinancialDocumentType $type,
        public string $confidence,
        public array $candidates,
        public bool $requiresReview,
    ) {}
}
