<?php

declare(strict_types=1);

namespace App\Trading\Domain\Strategies;

use Generator;
use InvalidArgumentException;

/** Closed, exact-version registry. No dynamic class, callback or latest fallback. */
final class DiagnosticStrategyRegistry
{
    public const CASH_BASELINE = 'cash-baseline-v1';

    public function resolve(string $version, array $parameters): DiagnosticSignalStrategy
    {
        if ($version === MovingAverageTrendStrategy::ALGORITHM_VERSION) {
            if (count($parameters) !== 2 || ! is_int($parameters['fast'] ?? null)
                || ! is_int($parameters['slow'] ?? null) || $parameters['fast'] < 1
                || $parameters['slow'] <= $parameters['fast'] || $parameters['slow'] > 1000) {
                throw new InvalidArgumentException('Invalid moving average parameters.');
            }

            return new class($parameters['fast'], $parameters['slow']) implements DiagnosticSignalStrategy
            {
                public function __construct(private readonly int $fast, private readonly int $slow) {}

                public function version(): string { return MovingAverageTrendStrategy::ALGORITHM_VERSION; }

                public function parameters(): array { return ['fast' => $this->fast, 'slow' => $this->slow]; }

                public function firstDecisionIndex(): int { return $this->slow - 1; }

                public function generate(iterable $closes): Generator
                {
                    yield from (new MovingAverageTrendStrategy())->generateIncrementally($closes, $this->fast, $this->slow);
                }
            };
        }
        if ($version === self::CASH_BASELINE && $parameters === []) {
            // Inert no-trade diagnostic benchmark, not a financial recommendation.
            return new class implements DiagnosticSignalStrategy
            {
                public function version(): string { return DiagnosticStrategyRegistry::CASH_BASELINE; }

                public function parameters(): array { return []; }

                public function firstDecisionIndex(): int { return 0; }

                public function generate(iterable $closes): Generator
                {
                    $index = 0;
                    foreach ($closes as $key => $close) {
                        if ($key !== $index || ! is_int($close) || $close <= 0) {
                            throw new InvalidArgumentException('Invalid ordered close.');
                        }
                        yield $index => 'HOLD';
                        $index++;
                    }
                }
            };
        }

        throw new InvalidArgumentException('Unsupported strategy version or parameters.');
    }
}
