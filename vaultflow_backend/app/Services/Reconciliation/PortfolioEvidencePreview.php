<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\DateRange;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Explicit declared asset scope only. Not a complete or qualified portfolio valuation. */
final class PortfolioEvidencePreview
{
    /**
     * @param list<array> $scope One cash or position basis per owned asset. For
     * multiple assets, declare the atomic exposure components included in each
     * value. These claims are not verified economic identities or ledger evidence.
     */
    public function evaluate(User $owner, array $scope, string $reportCurrency, int $scale,
        string $effectiveCutoff, DateTimeImmutable $knowledgeCutoff): array
    {
        DateRange::date($effectiveCutoff);
        if (! array_is_list($scope) || count($scope) > 100 || ! preg_match('/^[A-Z]{3}$/D', $reportCurrency)
            || $scale < 0 || $scale > 18) {
            $this->fail();
        }
        $seen = [];
        $components = $unmapped = $overlaps = $exposureOwners = [];
        foreach ($scope as $entry) {
            if (! is_array($entry) || ! is_string($entry['asset_id'] ?? null) || ! Str::isUuid($entry['asset_id'])
                || ! is_string($entry['source_currency'] ?? null) || ! in_array($entry['basis'] ?? null, ['cash', 'position'], true)) {
                $this->fail();
            }
            $assetId = strtolower($entry['asset_id']);
            if (isset($seen[$assetId])) {
                $this->fail();
            }
            $seen[$assetId] = true;
            $declared = $entry['exposure_components'] ?? null;
            if ($declared === null || $declared === []) {
                $unmapped[] = $assetId;
                $components[$assetId] = [];
            } else {
                if (! is_array($declared) || ! array_is_list($declared) || count($declared) > 100) {
                    $this->fail();
                }
                $components[$assetId] = [];
                foreach ($declared as $component) {
                    if (! is_array($component) || ! is_string($component['id'] ?? null)
                        || ! Str::isUuid($component['id'])
                        || ! in_array($component['kind'] ?? null, ['cash', 'custody_position', 'receivable_principal', 'accrued_interest'], true)) {
                        // Realized interest is a flow; it is not an extra asset component.
                        $this->fail();
                    }
                    $key = strtolower($component['id']);
                    if (isset($components[$assetId][$key])) {
                        $this->fail();
                    }
                    $components[$assetId][$key] = $component['kind'];
                    $exposureOwners[$key][] = $assetId;
                }
                ksort($components[$assetId], SORT_STRING);
            }
            foreach ($entry['basis'] === 'cash' ? ['cash_policy_id'] : ['quantity_policy_id', 'quote_policy_id'] as $key) {
                if (! is_string($entry[$key] ?? null) || ! Str::isUuid($entry[$key])) {
                    $this->fail();
                }
            }
            if ((isset($entry['fx_revision_id']) && (! is_string($entry['fx_revision_id']) || ! Str::isUuid($entry['fx_revision_id'])))
                || (isset($entry['fx_max_age_days']) && ! is_int($entry['fx_max_age_days']))) {
                $this->fail();
            }
        }

        foreach ($exposureOwners as $id => $assets) {
            if (count($assets) > 1) {
                sort($assets, SORT_STRING);
                $overlaps[$id] = $assets;
            }
        }
        sort($unmapped, SORT_STRING);
        ksort($overlaps, SORT_STRING);
        // A single asset is not a cross-asset sum. Multi-asset totals need an
        // explicit declaration of non-overlapping components. Never infer
        // equivalence from amount, currency, name, or asset type.
        $identityStatus = $overlaps !== [] ? 'overlapping_declared_exposure'
            : (count($scope) > 1 && $unmapped !== [] ? 'missing_exposure_declaration'
                : ($scope === [] ? 'empty_scope' : ($unmapped === [] ? 'declared_disjoint' : 'single_asset_only')));
        $aggregateAllowed = in_array($identityStatus, ['declared_disjoint', 'single_asset_only'], true);

        return DB::transaction(function () use ($owner, $scope, $reportCurrency, $scale, $effectiveCutoff, $knowledgeCutoff,
            $components, $unmapped, $overlaps, $identityStatus, $aggregateAllowed): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $valuation = new EvidenceValuationService();
            $signed = $absolute = '0';
            $tiers = ['fresh_unqualified' => '0', 'stale_unqualified' => '0', 'conflicting_unqualified' => '0'];
            $items = $unknown = [];
            foreach ($scope as $entry) {
                $id = strtolower($entry['asset_id']);
                $fxId = $entry['fx_revision_id'] ?? null;
                $fxAge = $entry['fx_max_age_days'] ?? null;
                $item = $entry['basis'] === 'cash'
                    ? $valuation->cashPreview($owner, $id, $entry['source_currency'], $reportCurrency, $scale,
                        $effectiveCutoff, $knowledgeCutoff, $entry['cash_policy_id'], $fxId, $fxAge)
                    : $valuation->positionPreview($owner, $id, $entry['source_currency'], $reportCurrency, $scale,
                        $effectiveCutoff, $knowledgeCutoff, $entry['quantity_policy_id'], $entry['quote_policy_id'], $fxId, $fxAge);
                $items[$id] = $item;
                $exact = $item['unrounded_estimate'];
                if ($exact === null) {
                    $unknown[] = $id;
                    continue;
                }
                if (! $aggregateAllowed) {
                    continue;
                }
                $magnitude = ltrim($exact, '-');
                $signed = bcadd($signed, $exact, 54);
                $absolute = bcadd($absolute, $magnitude, 54);
                $tier = $item['discrepancies'] !== [] ? 'conflicting_unqualified'
                    : ($item['freshness'] === 'stale' ? 'stale_unqualified' : 'fresh_unqualified');
                $tiers[$tier] = bcadd($tiers[$tier], $magnitude, 54);
            }
            $knownCount = count($items) - count($unknown);
            $nonzero = $aggregateAllowed && bccomp($absolute, '0', 54) > 0;
            $reliability = [];
            foreach ($tiers as $name => $amount) {
                $reliability[$name] = [
                    'absolute_exposure' => $aggregateAllowed ? $amount : null,
                    'denominator' => $aggregateAllowed ? $absolute : null,
                    'percentage_of_known_exposure' => $nonzero
                        ? $this->percentage($amount, $absolute) : null,
                ];
            }
            $subtotal = ! $aggregateAllowed || $knownCount === 0 ? null : bcround($signed, $scale, \RoundingMode::HalfEven);
            $complete = $aggregateAllowed && $items !== [] && $unknown === [];

            return [
                'basis' => 'explicit_declared_asset_scope', 'currency' => $reportCurrency, 'currency_scale' => $scale,
                'effective_cutoff' => $effectiveCutoff, 'knowledge_cutoff' => $knowledgeCutoff->format('Y-m-d\TH:i:s.uP'),
                'known_subtotal' => $subtotal, 'declared_scope_total' => $complete ? $subtotal : null,
                'declared_scope_complete' => $complete, 'portfolio_complete' => false,
                'qualified_amount' => null, 'qualified' => false,
                'unknown_asset_ids' => $unknown, 'known_count' => $knownCount, 'items' => $items,
                'absolute_known_exposure' => ! $aggregateAllowed || $knownCount === 0 ? null : $absolute,
                'reliability_of_known_exposure' => $reliability,
                'economic_identity_verified' => false, 'posting_authority' => false,
                'exposure_identity_status' => $identityStatus,
                'declared_exposure_components' => $components, 'unmapped_asset_ids' => $unmapped,
                'overlapping_exposure_ids' => array_keys($overlaps), 'overlapping_assets_by_exposure' => $overlaps,
                // Labels do not prove principal or accrued-interest amounts.
                'principal_interest_amounts_qualified' => false,
            ];
        }, 3);
    }

    /** Exact ratio rounded to hundredths of a percent, ties to even. */
    private function percentage(string $numerator, string $denominator): string
    {
        $scaled = bcmul($numerator, '10000', 54);
        $whole = bcdiv($scaled, $denominator, 0);
        $remainder = bcsub($scaled, bcmul($whole, $denominator, 54), 54);
        $comparison = bccomp(bcmul($remainder, '2', 54), $denominator, 54);
        if ($comparison > 0 || ($comparison === 0 && bcmod($whole, '2', 0) === '1')) {
            $whole = bcadd($whole, '1', 0);
        }

        return bcdiv($whole, '100', 2);
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['portfolio' => 'A bounded unique explicit asset and exposure valuation scope is required.']);
    }
}
