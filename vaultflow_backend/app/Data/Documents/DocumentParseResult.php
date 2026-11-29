<?php

declare(strict_types=1);

namespace App\Data\Documents;

use App\Enums\FinancialDocumentType;

/** Unverified extraction; no posting or approval authority. */
final readonly class DocumentParseResult
{
    public function __construct(
        public FinancialDocumentType $type,
        public string $parserId,
        public string $parserVersion,
        public array $fields,
        public array $warnings,
        public array $evidencePages,
    ) {}
}
