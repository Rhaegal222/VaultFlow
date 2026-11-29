<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\User;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Declared-source previews only. No ledger writes, inferred FX or qualification. */
final class EvidenceValuationService
{
    public function cashPreview(User $owner, string $assetId, string $sourceCurrency, string $reportCurrency,
        int $outputScale, string $effectiveCutoff, DateTimeImmutable $knowledgeCutoff, string $policyId): array
    {
        $this->validateOutput($sourceCurrency, $reportCurrency, $outputScale);

        return DB::transaction(function () use ($owner, $assetId, $sourceCurrency, $reportCurrency, $outputScale, $effectiveCutoff, $knowledgeCutoff, $policyId): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $cash = (new ObservationSelection())->select($owner, $assetId, 'cash_balance', $sourceCurrency, $effectiveCutoff, $knowledgeCutoff, $policyId);

            return $this->preview('cash_snapshot', [$cash], $sourceCurrency, $reportCurrency, $outputScale);
        }, 3);
    }

    public function positionPreview(User $owner, string $assetId, string $quoteCurrency, string $reportCurrency,
        int $outputScale, string $effectiveCutoff, DateTimeImmutable $knowledgeCutoff, string $quantityPolicyId, string $quotePolicyId): array
    {
        $this->validateOutput($quoteCurrency, $reportCurrency, $outputScale);

        return DB::transaction(function () use ($owner, $assetId, $quoteCurrency, $reportCurrency, $outputScale, $effectiveCutoff, $knowledgeCutoff, $quantityPolicyId, $quotePolicyId): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $selector = new ObservationSelection();
            $quantity = $selector->select($owner, $assetId, 'quantity', null, $effectiveCutoff, $knowledgeCutoff, $quantityPolicyId);
            $quote = $selector->select($owner, $assetId, 'quote', $quoteCurrency, $effectiveCutoff, $knowledgeCutoff, $quotePolicyId);

            return $this->preview('quantity_quote', [$quantity, $quote], $quoteCurrency, $reportCurrency, $outputScale);
        }, 3);
    }

    private function preview(string $basis, array $selections, string $sourceCurrency, string $reportCurrency, int $scale): array
    {
        $missing = [];
        $components = [];
        $dates = [];
        $values = [];
        $stale = false;
        $discrepancies = [];
        foreach ($selections as $index => $selection) {
            $metric = $basis === 'cash_snapshot' ? 'cash_balance' : ($index === 0 ? 'quantity' : 'quote');
            $selected = $selection['selected'];
            $components[$metric] = [
                'policy_id' => $selection['policy_id'], 'policy_version' => $selection['policy_version'],
                'revision_id' => $selected['revision_id'] ?? null, 'effective_on' => $selected['effective_on'] ?? null,
                'known_at' => $selected['known_at'] ?? null, 'verified_at' => $selected['verified_at'] ?? null,
                'freshness' => $selected['freshness'] ?? 'unknown', 'pin_id' => $selection['pin']['id'] ?? null,
            ];
            if ($selected === null || $selected['value'] === null) {
                $missing[] = $metric;
            } else {
                $dates[] = $selected['effective_on'];
                $values[] = $selected['value'];
            }
            $stale = $stale || ($selected['freshness'] ?? null) === 'stale';
            foreach ($selection['discrepancies'] as $conflict) {
                $discrepancies[] = ['metric' => $metric] + $conflict;
            }
        }
        if ($sourceCurrency !== $reportCurrency) {
            $missing[] = 'fx';
        }
        $amount = $minor = null;
        if ($missing === []) {
            // Registry inputs have <=18 fractional digits; product is exact at 36.
            $exact = $basis === 'cash_snapshot' ? $values[0] : bcmul($values[0], $values[1], 36);
            $amount = bcround($exact, $scale, \RoundingMode::HalfEven);
            $minor = bcmul($amount, '1'.str_repeat('0', $scale), 0);
        }

        return [
            'basis' => $basis, 'status' => $amount === null ? 'unknown' : 'estimate',
            'currency' => $reportCurrency, 'source_currency' => $sourceCurrency, 'currency_scale' => $scale,
            'estimate_amount' => $amount, 'estimate_minor' => $minor, 'qualified_amount' => null, 'qualified' => false,
            'effective_on' => $amount === null ? null : min($dates),
            'freshness' => $stale ? 'stale' : ($missing === [] ? 'fresh' : 'unknown'),
            'effective_cutoff' => $selections[0]['effective_cutoff'], 'knowledge_cutoff' => $selections[0]['knowledge_cutoff'],
            'missing' => $missing, 'components' => $components, 'discrepancies' => $discrepancies,
            'rounding' => 'half_even', 'posting_authority' => false,
        ];
    }

    private function validateOutput(string $source, string $report, int $scale): void
    {
        if (! preg_match('/^[A-Z]{3}$/D', $source) || ! preg_match('/^[A-Z]{3}$/D', $report) || $scale < 0 || $scale > 18) {
            throw ValidationException::withMessages(['valuation' => 'Explicit compatible currencies and output scale are required.']);
        }
    }
}
