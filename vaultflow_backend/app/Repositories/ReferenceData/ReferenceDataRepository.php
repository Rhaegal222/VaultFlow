<?php

declare(strict_types=1);

namespace App\Repositories\ReferenceData;

use App\Contracts\ReferenceData\ReferenceDataInterface;
use App\Models\TaxBracket;
use Illuminate\Database\Eloquent\Collection;

class ReferenceDataRepository implements ReferenceDataInterface
{
    public function findBrackets(string $country, int $year): Collection
    {
        return TaxBracket::where('country', $country)
            ->where('year', $year)
            ->orderBy('bracket_order')
            ->get();
    }

    public function latestYear(string $country): ?int
    {
        $year = TaxBracket::where('country', $country)->max('year');

        return $year !== null ? (int) $year : null;
    }
}
