<?php

namespace App\Services\FinancialPlanning\Strategies;

use InvalidArgumentException;

final class StrategyRegistry
{
    /** @var array<string, FinancialStrategy> */
    private array $strategies = [];

    /** @param iterable<FinancialStrategy> $strategies */
    public function __construct(iterable $strategies)
    {
        foreach ($strategies as $strategy) {
            if (isset($this->strategies[$strategy->key()])) {
                throw new InvalidArgumentException('Duplicate financial strategy identifier');
            }
            $this->strategies[$strategy->key()] = $strategy;
        }
    }

    public function evaluate(string $key, array $scenario): array
    {
        if (!isset($this->strategies[$key])) {
            throw new InvalidArgumentException('Unknown financial strategy');
        }

        return $this->strategies[$key]->evaluate($scenario);
    }

    public function keys(): array
    {
        return array_keys($this->strategies);
    }
}
