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
        if ($fastWindow < 1 || $slowWindow <= $fastWindow || $slowWindow > 1000) {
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
            $fast = array_sum(array_slice($closingPricesCents, $i - $fastWindow + 1, $fastWindow)) / $fastWindow;
            $slow = array_sum(array_slice($closingPricesCents, $i - $slowWindow + 1, $slowWindow)) / $slowWindow;
            $position = $fast > $slow;
            $signals[$i] = $position === $previousPosition ? 'HOLD' : ($position ? 'ENTER_LONG' : 'EXIT_LONG');
            $previousPosition = $position;
        }
        return $signals;
    }
}
