<?php
declare(strict_types=1);

namespace App\Services\Payslips;

use App\Models\Payslip;
use App\Models\User;

/** Retired direct AI persistence path. All uploads must enter DocumentIngestionService. */
class PayslipExtractionService
{
    public function extractAndStore(User $user, string $text, ?string $sourceFileName = null): Payslip
    {
        throw new \RuntimeException('Direct payslip extraction is disabled; use document review.');
    }
}
