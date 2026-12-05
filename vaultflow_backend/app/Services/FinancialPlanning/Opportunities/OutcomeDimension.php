<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\Opportunities;

use InvalidArgumentException;

/** A single explicitly defined incremental outcome dimension; never a universal score. */
final readonly class OutcomeDimension
{
    public function __construct(
        public string $metric,
        public string $unit,
        public ?string $currency,
        public int $scale,
        public string $direction,
        public string $methodVersion,
        public string $scenarioDigest,
    ) {
        foreach ([$metric, $unit, $methodVersion] as $identifier) {
            if (! preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,127}$/D', $identifier)) {
                throw new InvalidArgumentException('Invalid outcome dimension.');
            }
        }
        if ($scale < 0 || $scale > 18 || ! in_array($direction, ['higher', 'lower'], true)
            || (($unit === 'money') !== ($currency !== null))
            || ($currency !== null && ! preg_match('/^[A-Z]{3}$/D', $currency))
            || ! preg_match('/^[a-f0-9]{64}$/D', $scenarioDigest)) {
            throw new InvalidArgumentException('Invalid outcome scale or comparison basis.');
        }
    }

    public function sameAs(self $other): bool
    {
        return $this->metric === $other->metric && $this->unit === $other->unit
            && $this->currency === $other->currency && $this->scale === $other->scale
            && $this->direction === $other->direction && $this->methodVersion === $other->methodVersion
            && $this->scenarioDigest === $other->scenarioDigest;
    }
}
