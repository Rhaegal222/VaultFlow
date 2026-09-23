<?php

declare(strict_types=1);

namespace App\Services\ReferenceData;

use App\Contracts\ReferenceData\ReferenceDataInterface;
use App\Models\TaxBracket;
use Illuminate\Support\Collection;

/**
 * Business logic for the ReferenceData module: public, unauthenticated
 * reference data (tax brackets, bank CSV import profiles) that the
 * frontend uses to enrich its own bundled offline defaults.
 */
readonly class ReferenceDataService
{
    private const DEFAULT_COUNTRY = 'IT';

    public function __construct(
        private ReferenceDataInterface $repository,
    ) {}

    /**
     * @return Collection<int, array{minIncome: int, maxIncome: ?int, rate: float, baseTax: int}>
     */
    public function taxBrackets(?string $country, ?int $year): Collection
    {
        $country = strtoupper($country ?? self::DEFAULT_COUNTRY);

        $year ??= $this->repository->latestYear($country);

        if ($year === null) {
            return collect();
        }

        return $this->repository->findBrackets($country, $year)
            ->map(fn (TaxBracket $bracket) => [
                'minIncome' => $bracket->min_income,
                'maxIncome' => $bracket->max_income,
                'rate' => $bracket->rate,
                'baseTax' => $bracket->base_tax,
            ])
            ->values();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function bankProfiles(): array
    {
        return config('bank_profiles', []);
    }
}
