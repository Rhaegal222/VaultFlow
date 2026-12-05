<?php

declare(strict_types=1);

namespace App\Contracts\Documents;

use App\Data\Documents\DocumentParseResult;
use App\Data\Documents\PdfExtraction;
use App\Enums\FinancialDocumentType;

interface DocumentParser
{
    public function id(): string;

    public function version(): string;

    public function type(): FinancialDocumentType;

    public function supports(PdfExtraction $document): bool;

    public function parse(PdfExtraction $document): DocumentParseResult;
}
