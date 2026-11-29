<?php

declare(strict_types=1);

namespace App\Data\Reconciliation;

use InvalidArgumentException;

final readonly class MinorAmount
{
    /** Scale is explicit evidence, not inferred from a currency label. */
    public function __construct(public int $minor, public string $currency, public int $scale)
    {
        if (! preg_match('/^[A-Z]{3}$/D', $currency) || $scale < 0 || $scale > 18 || $minor === PHP_INT_MIN) {
            throw new InvalidArgumentException('Invalid exact amount.');
        }
    }

    public function compatibleWith(self $other): bool
    {
        return $this->currency === $other->currency && $this->scale === $other->scale;
    }
}
