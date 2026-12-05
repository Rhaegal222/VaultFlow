<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use App\Data\Reconciliation\MinorAmount;
use InvalidArgumentException;

/** Coverage of an explicitly supplied component set, never owner-wide completeness or authoritative wealth. */
final class IndicativePortfolioAggregationService
{
    /** Sum already-declared comparable cost basis components, without choosing tax lots or cost allocation. */
    public function costBasis(array $components, string $currency, int $scale): array
    {
        return $this->aggregate($components, $currency, $scale, ['cost_basis'], 'declared_cost_basis_components');
    }

    /** Liability values must be signed negative; unknown components are not zero. */
    public function portfolio(array $components, string $currency, int $scale): array
    {
        return $this->aggregate($components, $currency, $scale, ['cash','custody','receivable','liability'], 'declared_portfolio_components');
    }

    private function aggregate(array $components, string $currency, int $scale, array $kinds, string $basis): array
    {
        new MinorAmount(0, $currency, $scale);
        if (! array_is_list($components) || count($components) > 10000) {
            throw new InvalidArgumentException('A bounded explicit component list is required.');
        }
        $subtotals = [];
        foreach ($kinds as $kind) {
            $subtotals[$kind] = ['expected_count' => 0, 'known_count' => 0, 'observed_minor' => null, 'complete_minor' => null];
        }
        $ids = $missing = $provenance = [];
        $total = '0';
        $knownCount = 0;
        foreach ($components as $component) {
            if (! $component instanceof DeclaredValuationComponent || isset($ids[$component->id])
                || ! in_array($component->kind, $kinds, true)) {
                throw new InvalidArgumentException('Distinct component identities and compatible kinds are required.');
            }
            $ids[$component->id] = true;
            $entry = &$subtotals[$component->kind];
            $entry['expected_count']++;
            $amount = $component->amount;
            $provenance[] = ['id' => $component->id, 'kind' => $component->kind, 'source_revision' => $component->sourceRevision,
                'amount_minor' => $amount === null ? null : (string) $amount->minor];
            if ($amount === null) {
                $missing[] = $component->id;
            } else {
                if ($amount->currency !== $currency || $amount->scale !== $scale) {
                    throw new InvalidArgumentException('Implicit currency conversion or scale coercion is not allowed.');
                }
                $entry['known_count']++;
                $knownCount++;
                $entry['observed_minor'] = bcadd($entry['observed_minor'] ?? '0', (string) $amount->minor, 0);
                $total = bcadd($total, (string) $amount->minor, 0);
            }
            unset($entry);
        }
        foreach ($subtotals as &$entry) {
            if ($entry['expected_count'] > 0 && $entry['expected_count'] === $entry['known_count']) {
                $entry['complete_minor'] = $entry['observed_minor'];
            }
        }
        unset($entry);
        $complete = $components !== [] && $missing === [];
        // Stable input order in output for reproducible inspection. No receipt or source authenticity claim.
        usort($provenance, static fn (array $a, array $b): int => strcmp($a['id'], $b['id']));
        sort($missing, SORT_STRING);

        return [
            'basis' => $basis, 'status' => $complete ? 'estimate' : 'incomplete', 'currency' => $currency, 'currency_scale' => $scale,
            'expected_count' => count($components), 'known_count' => $knownCount, 'missing_ids' => $missing,
            'declared_scope_complete' => $complete, 'scope_is_owner_wide' => false,
            'observed_subtotal_minor' => $knownCount === 0 ? null : $total,
            'estimate_total_minor' => $complete ? $total : null, 'categories' => $subtotals,
            'declared_components' => $provenance,
            'qualified' => false, 'qualified_amount' => null, 'posting_authority' => false,
        ];
    }
}
