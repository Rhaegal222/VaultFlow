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
     * @param list<array> $scope One cash or position basis per owned asset.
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

        return DB::transaction(function () use ($owner, $scope, $reportCurrency, $scale, $effectiveCutoff, $knowledgeCutoff): array {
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
                $magnitude = ltrim($exact, '-');
                $signed = bcadd($signed, $exact, 54);
                $absolute = bcadd($absolute, $magnitude, 54);
                $tier = $item['discrepancies'] !== [] ? 'conflicting_unqualified'
                    : ($item['freshness'] === 'stale' ? 'stale_unqualified' : 'fresh_unqualified');
                $tiers[$tier] = bcadd($tiers[$tier], $magnitude, 54);
            }
            $knownCount = count($items) - count($unknown);
            $nonzero = bccomp($absolute, '0', 54) > 0;
            $reliability = [];
            foreach ($tiers as $name => $amount) {
                $reliability[$name] = [
                    'absolute_exposure' => $amount,
                    'denominator' => $absolute,
                    'percentage_of_known_exposure' => $nonzero
                        ? $this->percentage($amount, $absolute) : null,
                ];
            }
            $subtotal = $knownCount === 0 ? null : bcround($signed, $scale, \RoundingMode::HalfEven);
            $complete = $items !== [] && $unknown === [];

            return [
                'basis' => 'explicit_declared_asset_scope', 'currency' => $reportCurrency, 'currency_scale' => $scale,
                'effective_cutoff' => $effectiveCutoff, 'knowledge_cutoff' => $knowledgeCutoff->format('Y-m-d\TH:i:s.uP'),
                'known_subtotal' => $subtotal, 'declared_scope_total' => $complete ? $subtotal : null,
                'declared_scope_complete' => $complete, 'portfolio_complete' => false,
                'qualified_amount' => null, 'qualified' => false,
                'unknown_asset_ids' => $unknown, 'known_count' => $knownCount, 'items' => $items,
                'absolute_known_exposure' => $knownCount === 0 ? null : $absolute,
                'reliability_of_known_exposure' => $reliability,
                'economic_identity_verified' => false, 'posting_authority' => false,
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
        throw ValidationException::withMessages(['portfolio' => 'A bounded unique explicit asset valuation scope is required.']);
    }
}
