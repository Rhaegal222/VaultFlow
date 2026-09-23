<?php

declare(strict_types=1);

namespace App\Data\Payslips;

use Spatie\LaravelData\Data;

/**
 * DTO for uploading a payslip: plain text already extracted from the PDF
 * (see PayslipExtractionService) plus the optional original file name.
 */
class PayslipData extends Data
{
    public function __construct(
        public string $text,
        public ?string $source_file_name = null,
    ) {}
}
