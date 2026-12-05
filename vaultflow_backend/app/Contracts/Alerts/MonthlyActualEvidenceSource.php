<?php

declare(strict_types=1);

namespace App\Contracts\Alerts;

use App\Models\User;

/** Trusted server dependency, never supplied by a client. */
interface MonthlyActualEvidenceSource
{
    /** @param list<string> $assetIds */
    public function monthlyActual(User $owner, array $assetIds, string $month, string $currency, int $scale, string $metric): array;
}
