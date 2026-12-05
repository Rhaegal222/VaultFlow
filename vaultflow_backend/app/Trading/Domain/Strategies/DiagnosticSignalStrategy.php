<?php

declare(strict_types=1);

namespace App\Trading\Domain\Strategies;

use Generator;

/** Internal reviewed algorithms only; this interface is not a security sandbox. */
interface DiagnosticSignalStrategy
{
    public function version(): string;

    /** Canonical, validated configuration; no caller-provided identity. */
    public function parameters(): array;

    public function firstDecisionIndex(): int;

    /** Yield exactly one decision per eligible close before reading another. */
    public function generate(iterable $closes): Generator;
}
