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
        int $outputScale, string $effectiveCutoff, DateTimeImmutable $knowledgeCutoff, string $policyId, ?string $fxRevisionId = null, ?int $fxMaxAgeDays = null, bool $captureEvidence = false): array
    {
        $this->validateOutput($sourceCurrency, $reportCurrency, $outputScale);

        return DB::transaction(function () use ($owner, $assetId, $sourceCurrency, $reportCurrency, $outputScale, $effectiveCutoff, $knowledgeCutoff, $policyId, $fxRevisionId, $fxMaxAgeDays, $captureEvidence): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $cash = (new ObservationSelection())->select($owner, $assetId, 'cash_balance', $sourceCurrency, $effectiveCutoff, $knowledgeCutoff, $policyId);

            return $this->preview('cash_snapshot', [$cash], $sourceCurrency, $reportCurrency, $outputScale, $owner, $fxRevisionId, $fxMaxAgeDays, $knowledgeCutoff, $captureEvidence);
        }, 3);
    }

    public function positionPreview(User $owner, string $assetId, string $quoteCurrency, string $reportCurrency,
        int $outputScale, string $effectiveCutoff, DateTimeImmutable $knowledgeCutoff, string $quantityPolicyId, string $quotePolicyId, ?string $fxRevisionId = null, ?int $fxMaxAgeDays = null, bool $captureEvidence = false): array
    {
        $this->validateOutput($quoteCurrency, $reportCurrency, $outputScale);

        return DB::transaction(function () use ($owner, $assetId, $quoteCurrency, $reportCurrency, $outputScale, $effectiveCutoff, $knowledgeCutoff, $quantityPolicyId, $quotePolicyId, $fxRevisionId, $fxMaxAgeDays, $captureEvidence): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $selector = new ObservationSelection();
            $quantity = $selector->select($owner, $assetId, 'quantity', null, $effectiveCutoff, $knowledgeCutoff, $quantityPolicyId);
            $quote = $selector->select($owner, $assetId, 'quote', $quoteCurrency, $effectiveCutoff, $knowledgeCutoff, $quotePolicyId);

            return $this->preview('quantity_quote', [$quantity, $quote], $quoteCurrency, $reportCurrency, $outputScale, $owner, $fxRevisionId, $fxMaxAgeDays, $knowledgeCutoff, $captureEvidence);
        }, 3);
    }

    /**
     * Current reviewed closing snapshots only. No historical knowledge cutoff,
     * balance roll-forward, account identity qualification or implicit FX.
     */
    public function reviewedCashPreview(User $owner, string $assetId, string $reportCurrency,
        int $outputScale, string $effectiveCutoff, int $maxAgeDays, bool $captureEvidence = false): array
    {
        $this->validateOutput('EUR', $reportCurrency, $outputScale);
        $asOf = \App\Data\Reconciliation\DateRange::date($effectiveCutoff);
        if ($maxAgeDays < 0 || $maxAgeDays > 36500) {
            throw ValidationException::withMessages(['valuation' => 'An explicit bounded maximum age is required.']);
        }
        // One database statement reads all currently valid document snapshots.
        $candidates = (new ReviewedStatementBalances())->currentCandidates($owner, $assetId, $effectiveCutoff);
        $result = $this->reviewedCashFromCandidates($candidates, $reportCurrency, $outputScale, $effectiveCutoff, $maxAgeDays);
        if ($captureEvidence) {
            $result['capture_evidence'] = $candidates;
        }
        return $result;
    }

    /** Internal pure arithmetic over captured document candidates; no database read. */
    public function reviewedCashFromCandidates(array $candidates, string $reportCurrency, int $outputScale,
        string $effectiveCutoff, int $maxAgeDays): array
    {
        $this->validateOutput('EUR', $reportCurrency, $outputScale);
        $asOf = \App\Data\Reconciliation\DateRange::date($effectiveCutoff);
        if ($maxAgeDays < 0 || $maxAgeDays > 36500 || count($candidates) > 10000) {
            throw ValidationException::withMessages(['valuation' => 'A bounded document candidate scope and age are required.']);
        }
        $ids = [];
        foreach ($candidates as $candidate) {
            if (($candidate['currency'] ?? null) !== 'EUR' || ($candidate['currency_scale'] ?? null) !== 2
                || ! is_int($candidate['amount_minor'] ?? null) || ($candidate['qualified'] ?? null) !== false
                || ! is_string($candidate['id'] ?? null) || isset($ids[$candidate['id']])
                || \App\Data\Reconciliation\DateRange::date($candidate['effective_on']) > $asOf) {
                throw ValidationException::withMessages(['valuation' => 'Consistent distinct reviewed balance evidence is required.']);
            }
            $ids[$candidate['id']] = true;
        }
        $latestDate = $candidates === [] ? null : max(array_column($candidates, 'effective_on'));
        $latest = $latestDate === null ? [] : array_values(array_filter($candidates,
            fn (array $candidate): bool => $candidate['effective_on'] === $latestDate));
        $amounts = array_values(array_unique(array_column($latest, 'amount_minor'), SORT_REGULAR));
        $missing = [];
        if ($latest === []) {
            $missing[] = 'reviewed_cash_balance';
        }
        if ($reportCurrency !== 'EUR') {
            $missing[] = 'fx';
        }
        $conflict = count($amounts) > 1;
        $age = $latestDate === null ? null : \App\Data\Reconciliation\DateRange::date($latestDate)->diff($asOf)->days;
        $freshness = $age === null ? 'unknown' : ($age <= $maxAgeDays ? 'fresh' : 'stale');
        $amount = $minor = null;
        if ($missing === [] && ! $conflict) {
            $exact = bcdiv((string) $amounts[0], '100', 2);
            $amount = bcround($exact, $outputScale, \RoundingMode::HalfEven);
            $minor = bcmul($amount, '1'.str_repeat('0', $outputScale), 0);
        }

        return [
            'basis' => 'current_reviewed_closing_snapshot',
            'status' => $conflict ? 'requires_review' : ($amount === null ? 'unknown' : 'estimate'),
            'currency' => $reportCurrency, 'source_currency' => 'EUR', 'currency_scale' => $outputScale,
            'estimate_amount' => $amount, 'estimate_minor' => $minor, 'qualified_amount' => null, 'qualified' => false,
            'effective_on' => $latestDate, 'effective_cutoff' => $effectiveCutoff,
            'age_days' => $age, 'max_age_days' => $maxAgeDays, 'freshness' => $freshness,
            'missing' => $missing, 'conflicting_closing_balances' => $conflict,
            'source_observation_ids' => array_column($latest, 'id'),
            'document_extraction_ids' => array_column($latest, 'document_extraction_id'),
            'snapshots' => $latest,
            'account_binding' => 'owner_declared', 'movement_roll_forward' => false,
            'historical_replay' => false, 'posting_authority' => false, 'rounding' => 'half_even',
        ];
    }

    private function preview(string $basis, array $selections, string $sourceCurrency, string $reportCurrency, int $scale, User $owner, ?string $fxRevisionId, ?int $fxMaxAgeDays, DateTimeImmutable $knowledgeCutoff, bool $captureEvidence): array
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
        $fx = null;
        if ($sourceCurrency === $reportCurrency && ($fxRevisionId !== null || $fxMaxAgeDays !== null)) {
            throw ValidationException::withMessages(['fx' => 'FX is not applicable to an identical currency pair.']);
        }
        if ($sourceCurrency !== $reportCurrency) {
            if ($fxRevisionId === null && $fxMaxAgeDays === null) {
                $missing[] = 'fx';
            } elseif ($fxRevisionId === null || $fxMaxAgeDays === null) {
                throw ValidationException::withMessages(['fx' => 'An explicit rate revision and maximum age are required.']);
            } else {
                $fx = (new FxEvidenceRegistry())->resolve($owner, $sourceCurrency, $reportCurrency, $fxRevisionId,
                    $selections[0]['effective_cutoff'], $knowledgeCutoff, $fxMaxAgeDays);
                if ($fx === null || $fx['rate'] === null) {
                    $missing[] = 'fx';
                } else {
                    $dates[] = $fx['effective_on'];
                    $stale = $stale || $fx['freshness'] === 'stale';
                }
            }
        }
        $amount = $minor = $exact = null;
        if ($missing === []) {
            // Registry inputs have <=18 fractional digits; product is exact at 36.
            $exact = $basis === 'cash_snapshot' ? $values[0] : bcmul($values[0], $values[1], 36);
            if ($fx !== null) {
                $exact = bcmul($exact, $fx['rate'], 54);
            }
            $amount = bcround($exact, $scale, \RoundingMode::HalfEven);
            $minor = bcmul($amount, '1'.str_repeat('0', $scale), 0);
        }

        $result = [
            'basis' => $basis, 'status' => $amount === null ? 'unknown' : 'estimate',
            'currency' => $reportCurrency, 'source_currency' => $sourceCurrency, 'currency_scale' => $scale,
            'estimate_amount' => $amount, 'estimate_minor' => $minor, 'unrounded_estimate' => $exact, 'qualified_amount' => null, 'qualified' => false,
            'effective_on' => $amount === null ? null : min($dates),
            'freshness' => $stale ? 'stale' : ($missing === [] ? 'fresh' : 'unknown'),
            'effective_cutoff' => $selections[0]['effective_cutoff'], 'knowledge_cutoff' => $selections[0]['knowledge_cutoff'],
            'missing' => $missing, 'components' => $components, 'discrepancies' => $discrepancies, 'fx' => $fx,
            'rounding' => 'half_even', 'posting_authority' => false,
        ];
        if ($captureEvidence) {
            $evidence = [];
            foreach ($selections as $index => $selection) {
                $metric = $basis === 'cash_snapshot' ? 'cash_balance' : ($index === 0 ? 'quantity' : 'quote');
                $policy = (new ObservationSelectionPolicyRegistry())->knownPolicy($owner, $metric, $selection['policy_id'], $knowledgeCutoff);
                $evidence[$metric] = [
                    'policy' => ['id' => $policy->id, 'version' => (int) $policy->version,
                        'manual_rank' => (int) $policy->manual_rank, 'estimate_rank' => (int) $policy->estimate_rank,
                        'max_age_days' => (int) $policy->max_age_days, 'fresh_first' => (bool) $policy->fresh_first],
                    'selection' => $selection,
                ];
            }
            $result['capture_evidence'] = $evidence;
        }
        return $result;
    }

    private function validateOutput(string $source, string $report, int $scale): void
    {
        if (! preg_match('/^[A-Z]{3}$/D', $source) || ! preg_match('/^[A-Z]{3}$/D', $report) || $scale < 0 || $scale > 18) {
            throw ValidationException::withMessages(['valuation' => 'Explicit compatible currencies and output scale are required.']);
        }
    }
}
