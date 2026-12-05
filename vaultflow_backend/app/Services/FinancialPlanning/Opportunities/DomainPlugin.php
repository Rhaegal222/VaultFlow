<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\Opportunities;

/**
 * Internal v1 extension boundary. No fixed domain list, goal or asset class.
 * Implementations must be deterministic and side-effect free; they return declared
 * estimates only. This interface is not a sandbox or authorization mechanism.
 */
interface DomainPlugin
{
    public function domain(): string;

    public function estimate(OpportunityDefinition $definition, OutcomeDimension $dimension,
        \DateTimeImmutable $asOf): OutcomeEstimate;
}
