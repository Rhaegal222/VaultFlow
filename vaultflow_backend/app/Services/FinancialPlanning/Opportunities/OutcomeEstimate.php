<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\Opportunities;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Declared scenario range, not a probability interval or an authenticated estimate.
 * Signed scaled integers avoid floating-point arithmetic. Null is unknown, not zero.
 */
final readonly class OutcomeEstimate
{
    public function __construct(
        public OpportunityDefinition $definition,
        public OutcomeDimension $dimension,
        public DateTimeImmutable $asOf,
        public ?int $lower,
        public ?int $central,
        public ?int $upper,
    ) {
        if (($lower === null || $central === null || $upper === null)
            ? ! ($lower === null && $central === null && $upper === null)
            : ($lower > $central || $central > $upper)) {
            throw new InvalidArgumentException('Invalid declared outcome range.');
        }
    }

    /** Compare one dimension only. Never grants qualification or execution authority. */
    public function compare(self $other): string
    {
        $a = $this->definition;
        $b = $other->definition;
        if (! $this->dimension->sameAs($other->dimension) || $a->baselineDigest !== $b->baselineDigest
            || $a->comparisonScopeDigest !== $b->comparisonScopeDigest
            || $a->horizonStart != $b->horizonStart || $a->horizonEnd != $b->horizonEnd
            || $this->asOf != $other->asOf) {
            return 'incomparable';
        }
        if (! $a->availableAt($this->asOf) || ! $b->availableAt($other->asOf)
            || $this->lower === null || $other->lower === null) {
            return 'unknown';
        }
        if ($this->lower === $this->upper && $other->lower === $other->upper
            && $this->lower === $other->lower) {
            return 'equal_point';
        }
        $higher = $this->dimension->direction === 'higher';
        if ($this->lower > $other->upper) {
            return $higher ? 'declared_range_better' : 'declared_range_worse';
        }
        if ($this->upper < $other->lower) {
            return $higher ? 'declared_range_worse' : 'declared_range_better';
        }

        return 'overlap';
    }
}
