<?php

declare(strict_types=1);

namespace App\Contracts\ReferenceData;

use App\Models\TaxBracket;
use Illuminate\Database\Eloquent\Collection;

/**
 * Data-access contract for the ReferenceData module (see
 * App\Repositories\ReferenceData\ReferenceDataRepository). Covers public,
 * unauthenticated reference data — currently tax brackets. Bank CSV import
 * profiles are plain config (config/bank_profiles.php), not Eloquent, so
 * they are read directly by App\Services\ReferenceData\ReferenceDataService
 * and are intentionally not part of this contract (STD-008 §4.5 reserves
 * the Repository layer for Eloquent/Query Builder access).
 */
interface ReferenceDataInterface
{
    /**
     * @return Collection<int, TaxBracket>
     */
    public function findBrackets(string $country, int $year): Collection;

    public function latestYear(string $country): ?int;
}
