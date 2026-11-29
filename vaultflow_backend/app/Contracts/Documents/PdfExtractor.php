<?php

declare(strict_types=1);

namespace App\Contracts\Documents;

use App\Data\Documents\PdfExtraction;

interface PdfExtractor
{
    public function extract(string $bytes): PdfExtraction;
}
