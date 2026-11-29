<?php

declare(strict_types=1);

namespace App\Data\Accounting;

use App\Data\Reconciliation\MinorAmount;
use InvalidArgumentException;
use OverflowException;

/** An exact planning value in minor units; never a settlement amount. */
final readonly class RationalMinorAmount
{
    public function __construct(public string $numerator, public int $denominator, public string $currency, public int $scale)
    {
        if (! preg_match('/^-?(0|[1-9][0-9]{0,39})$/D', $numerator) || $denominator < 1) {
            throw new InvalidArgumentException('Invalid planning ratio.');
        }
        new MinorAmount(0, $currency, $scale);
    }

    /** Explicit estimate boundary; compare the exact remainder, including ties. */
    public function roundHalfEvenEstimate(): MinorAmount
    {
        $absolute = ltrim($this->numerator, '-');
        $divisor = (string) $this->denominator;
        $quotient = bcdiv($absolute, $divisor, 0);
        $remainder = bcmod($absolute, $divisor, 0);
        $comparison = bccomp(bcmul($remainder, '2', 0), $divisor, 0);
        if ($comparison > 0 || ($comparison === 0 && bcmod($quotient, '2', 0) === '1')) {
            $quotient = bcadd($quotient, '1', 0);
        }
        if (bccomp($quotient, (string) PHP_INT_MAX, 0) > 0) {
            throw new OverflowException('Estimate exceeds the supported minor-unit range.');
        }
        $minor = (int) $quotient;

        return new MinorAmount(str_starts_with($this->numerator, '-') ? -$minor : $minor, $this->currency, $this->scale);
    }
}
