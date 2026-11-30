<?php

namespace App\Trading\Domain\Strategies;

use InvalidArgumentException;

/**
 * Pure long-only signal generator for sorted completed closing-price bars.
 * Does not execute orders. Signals indicate decisions AFTER bar close.
 */
final class MovingAverageTrendStrategy
{
    public function generate(array $closingPricesCents, int $fastWindow, int $slowWindow): array
    {
        if (! array_is_list($closingPricesCents) || $fastWindow < 1 || $slowWindow <= $fastWindow || $slowWindow > 1000) {
            throw new InvalidArgumentException('Invalid moving average windows');
        }
        foreach ($closingPricesCents as $price) {
            if (!is_int($price) || $price <= 0) {
                throw new InvalidArgumentException('Close prices must be positive integer cents');
            }
        }
        $signals = [];
        $previousPosition = false;
        $n = count($closingPricesCents);
        for ($i = $slowWindow - 1; $i < $n; $i++) {
            [$fastWhole, $fastRemainder] = $this->meanParts($closingPricesCents, $i - $fastWindow + 1, $fastWindow);
            [$slowWhole, $slowRemainder] = $this->meanParts($closingPricesCents, $i - $slowWindow + 1, $slowWindow);
            $position = $fastWhole > $slowWhole || ($fastWhole === $slowWhole
                && $fastRemainder * $slowWindow > $slowRemainder * $fastWindow);
            $signals[$i] = $position === $previousPosition ? 'HOLD' : ($position ? 'ENTER_LONG' : 'EXIT_LONG');
            $previousPosition = $position;
        }
        return $signals;
    }

    /** Exact quotient and remainder of the mean without summing large prices.
     * Each quotient sum is <= PHP_INT_MAX; remainder sum < window squared.
     */
    private function meanParts(array $prices, int $start, int $window): array
    {
        $whole = $remainder = 0;
        for ($i = $start; $i < $start + $window; $i++) {
            $whole += intdiv($prices[$i], $window);
            $remainder += $prices[$i] % $window;
        }

        return [$whole + intdiv($remainder, $window), $remainder % $window];
    }
}
