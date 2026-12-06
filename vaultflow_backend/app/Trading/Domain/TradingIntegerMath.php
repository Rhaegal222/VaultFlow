<?php

declare(strict_types=1);

namespace App\Trading\Domain;

use InvalidArgumentException;
use OverflowException;

/** Nonnegative integer cents; no floating-point fallback or saturation. */
final class TradingIntegerMath
{
    public static function add(int $left, int $right): int
    {
        self::nonnegative($left, $right);
        if ($left > PHP_INT_MAX - $right) {
            throw new OverflowException('Trading amount exceeds integer range.');
        }

        return $left + $right;
    }

    public static function multiply(int $left, int $right): int
    {
        self::nonnegative($left, $right);
        if ($right !== 0 && $left > intdiv(PHP_INT_MAX, $right)) {
            throw new OverflowException('Trading amount exceeds integer range.');
        }

        return $left * $right;
    }

    private static function nonnegative(int $left, int $right): void
    {
        if ($left < 0 || $right < 0) {
            throw new InvalidArgumentException('Trading amount must be nonnegative.');
        }
    }
}
