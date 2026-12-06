<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use App\Data\Reconciliation\MinorAmount;
use InvalidArgumentException;

/** Declared, disjoint component identity; not an authenticated position or accounting record. */
final readonly class DeclaredValuationComponent
{
    public function __construct(
        public string $id,
        public string $kind,
        public ?MinorAmount $amount,
        public ?string $sourceRevision = null,
    ) {
        if (! preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,127}$/D', $id)
            || ! in_array($kind, ['cash', 'custody', 'receivable', 'liability', 'cost_basis'], true)
            || ($sourceRevision !== null && ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,127}$/D', $sourceRevision))
            || ($amount !== null && ($kind === 'liability' ? $amount->minor > 0 : $amount->minor < 0))) {
            throw new InvalidArgumentException('Invalid declared valuation component.');
        }
    }
}
