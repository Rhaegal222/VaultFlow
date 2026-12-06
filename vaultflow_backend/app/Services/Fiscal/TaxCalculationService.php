<?php

declare(strict_types=1);

namespace App\Services\Fiscal;

use App\Contracts\Fiscal\FiscalQuotePort;
use App\Data\Fiscal\FiscalQuote;
use App\Data\Fiscal\FiscalResult;
use App\Data\Fiscal\FiscalStatus;
use App\Data\Reconciliation\MinorAmount;

/** Pure progressive estimate; no financial mutation, provider calls, or statutory rounding claims. */
final readonly class TaxCalculationService implements FiscalQuotePort
{
    public function __construct(private FiscalRuleRegistry $registry) {}

    public function evaluate(FiscalQuote $quote): FiscalResult
    {
        $failure = static fn (FiscalStatus $status, string $reason): FiscalResult =>
            new FiscalResult($quote, $status, null, null, null, null, [$reason]);

        if (! $this->registry->supportsJurisdiction($quote->jurisdiction)) {
            return $failure(FiscalStatus::Unsupported, 'jurisdiction_not_configured');
        }
        $rules = $this->registry->applicable($quote);
        if ($rules === []) {
            return $failure(FiscalStatus::Unknown, 'no_applicable_rule_at_cutoffs');
        }
        if (count($rules) !== 1) {
            return new FiscalResult(
                $quote, FiscalStatus::RequiresReview, null, null, null, null, ['ambiguous_rule_versions'],
                candidateRuleFingerprints: array_map(static fn (FiscalRule $rule): string => $rule->fingerprint(), $rules),
            );
        }
        $rule = $rules[0];
        $fingerprint = $rule->fingerprint();
        $invalidation = $this->registry->invalidationAt($rule, $quote->knownAt);
        if ($invalidation !== null || ($rule->reviewUntil !== null && $quote->knownAt >= $rule->reviewUntil)) {
            return new FiscalResult(
                $quote, FiscalStatus::Unknown, null, $rule->id, $rule->version, $rule->sourceReference,
                [$invalidation !== null ? 'rule_invalidated_at_cutoff' : 'rule_review_window_expired'], $rule->requiredCostKeys,
                $fingerprint, $rule->sourceDigest, [$fingerprint], $rule->reviewUntil, $invalidation,
            );
        }
        $costs = \App\Data\Fiscal\FiscalCostAssessment::assess($quote, $rule->requiredCostKeys);
        if ($quote->taxableBasis === null || $costs->missingKeys !== [] || $costs->unknownKeys !== []) {
            return new FiscalResult(
                $quote, FiscalStatus::Unknown, null, $rule->id, $rule->version, $rule->sourceReference,
                ['required_input_unknown', 'costs_not_independently_verified'], $rule->requiredCostKeys,
                $fingerprint, $rule->sourceDigest, [$fingerprint], $rule->reviewUntil,
            );
        }
        $tax = $this->progressive($quote->taxableBasis->minor, $rule);

        return new FiscalResult(
            $quote, FiscalStatus::Estimated, new MinorAmount($tax, $quote->currency, $quote->scale),
            $rule->id, $rule->version, $rule->sourceReference,
            ['scenario_assumption_only', 'half_even_estimate', 'eligibility_not_verified', 'costs_not_independently_verified'],
            $rule->requiredCostKeys, $fingerprint, $rule->sourceDigest, [$fingerprint], $rule->reviewUntil,
        );
    }

    private function progressive(int $base, FiscalRule $rule): int
    {
        $lower = 0;
        $whole = 0;
        $fraction = 0;
        foreach ($rule->brackets as $bracket) {
            $upper = min($base, $bracket['upper'] ?? $base);
            $width = $upper - $lower;
            $rate = $bracket['rateBps'];
            // Split before multiplying: even PHP_INT_MAX at 100% remains exact.
            $product = ($width % 10000) * $rate;
            $whole += intdiv($width, 10000) * $rate + intdiv($product, 10000);
            $fraction += $product % 10000;
            if ($upper === $base) {
                break;
            }
            $lower = $upper;
        }
        $whole += intdiv($fraction, 10000);
        $remainder = $fraction % 10000;

        return $whole + (int) ($remainder > 5000 || ($remainder === 5000 && $whole % 2 === 1));
    }
}
