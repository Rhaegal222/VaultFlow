<?php

declare(strict_types=1);

namespace App\Contracts\Documents;

use App\Data\Documents\NormalizedStatement;
use App\Data\Documents\PdfExtraction;

interface StatementParser extends DocumentParser
{
    public function parseStatement(PdfExtraction $document): NormalizedStatement;
}
