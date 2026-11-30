<?php

declare(strict_types=1);

namespace App\Services\Alerts;

use App\Contracts\Alerts\MonthlyActualEvidenceSource;
use App\Models\User;
use App\Services\Accounting\FinancialAlertEvidence;

/** Candidate adapter: do not bind until the exact P3 producer is integrated. */
final readonly class P3MonthlyActualEvidenceSource implements MonthlyActualEvidenceSource
{
    public function __construct(private FinancialAlertEvidence $producer) {}

    public function monthlyActual(User $owner, array $assetIds, string $month, string $currency, int $scale, string $metric): array
    {
        return $this->producer->monthlyActual($owner, $assetIds, $month, $currency, $scale, $metric);
    }
}
