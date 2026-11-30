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
        if (! array_is_list($closingPricesCents)) {
            throw new InvalidArgumentException('Close prices must be a list');
        }

        return iterator_to_array($this->generateIncrementally($closingPricesCents, $fastWindow, $slowWindow));
    }

    public const ALGORITHM_VERSION = 'moving-average-exact-v1';

    /** Yield each decision before requesting the next close from the input. */
    public function generateIncrementally(iterable $closingPricesCents, int $fastWindow, int $slowWindow): \Generator
    {
        if ($fastWindow < 1 || $slowWindow <= $fastWindow || $slowWindow > 1000) {
            throw new InvalidArgumentException('Invalid moving average windows');
        }
        $window = [];
        $previousPosition = false;
        $index = 0;
        foreach ($closingPricesCents as $key => $price) {
            if ($key !== $index || ! is_int($price) || $price <= 0) {
                throw new InvalidArgumentException('Close prices must be ordered positive integer cents');
            }
            $window[] = $price;
            if (count($window) > $slowWindow) {
                array_shift($window);
            }
            if (count($window) === $slowWindow) {
                [$fastWhole, $fastRemainder] = $this->meanParts($window, $slowWindow - $fastWindow, $fastWindow);
                [$slowWhole, $slowRemainder] = $this->meanParts($window, 0, $slowWindow);
                $position = $fastWhole > $slowWhole || ($fastWhole === $slowWhole
                    && $fastRemainder * $slowWindow > $slowRemainder * $fastWindow);
                yield $index => $position === $previousPosition ? 'HOLD' : ($position ? 'ENTER_LONG' : 'EXIT_LONG');
                $previousPosition = $position;
            }
            $index++;
        }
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
