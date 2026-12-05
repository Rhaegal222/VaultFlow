<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\Contributions;

use InvalidArgumentException;

/** Declared arithmetic only: no market qualification, contribution eligibility or execution. */
final class DeclaredDrawdownPreview
{
    /**
     * Prices are declared positive comparable integer ticks, threshold is an explicit
     * nonnegative fraction in basis points (10000 = 100%). No default threshold.
     * The supplied high is not independently established as a 52-week high.
     */
    public function inspect(?string $priceTicks, ?string $highTicks, ?int $thresholdBps,
        ?bool $comparable, ?bool $complete, ?bool $fresh): array
    {
        foreach ([$priceTicks, $highTicks] as $value) {
            if ($value !== null && preg_match('/^[1-9][0-9]{0,15}$/D', $value) !== 1) {
                throw new InvalidArgumentException('Invalid declared price ticks.');
            }
        }
        if ($thresholdBps !== null && ($thresholdBps < 0 || $thresholdBps > 10000)) {
            throw new InvalidArgumentException('Invalid declared threshold.');
        }
        $numerator = $denominator = $met = null;
        $status = 'unknown';
        if ($priceTicks !== null && $highTicks !== null && $comparable === true
            && $complete === true && $fresh === true) {
            if (bccomp($priceTicks, $highTicks, 0) > 0) {
                $status = 'inconsistent_high';
            } else {
                $numerator = bcsub($highTicks, $priceTicks, 0);
                $denominator = $highTicks;
                $status = 'declared_only';
                if ($thresholdBps !== null) {
                    $met = bccomp(bcmul($numerator, '10000', 0),
                        bcmul($denominator, (string) $thresholdBps, 0), 0) >= 0;
                }
            }
        }

        return [
            'schema' => 'declared_drawdown_preview.v1',
            'status' => $status,
            'declared_drawdown_numerator' => $numerator,
            'declared_drawdown_denominator' => $denominator,
            'declared_threshold_bps' => $thresholdBps,
            'declared_threshold_met' => $met,
            'market_evidence_verified' => false,
            'eligible' => null,
            'proposed_extra_minor' => null,
            'qualified' => false,
            'action_authority' => false,
        ];
    }
}
