<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\DateRange;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

/** Reproducible selection of declared evidence; never a posting or verified valuation authority. */
final class ObservationSelection
{
    public function select(User $owner, string $assetId, string $metric, ?string $currency, string $effectiveCutoff,
        DateTimeImmutable $knowledgeCutoff, string $policyId): array
    {
        // All observation, policy and review writers serialize on the same owner.
        return DB::transaction(function () use ($owner, $assetId, $metric, $currency, $effectiveCutoff, $knowledgeCutoff, $policyId): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();

            return $this->selectLocked($owner, $assetId, $metric, $currency, $effectiveCutoff, $knowledgeCutoff, $policyId);
        }, 3);
    }

    private function selectLocked(User $owner, string $assetId, string $metric, ?string $currency, string $effectiveCutoff,
        DateTimeImmutable $knowledgeCutoff, string $policyId): array
    {
        $asOf = DateRange::date($effectiveCutoff);
        if (! in_array($metric, ['cash_balance', 'quantity', 'quote'], true)
            || ($metric === 'quantity' ? $currency !== null : $currency === null || ! preg_match('/^[A-Z]{3}$/D', $currency))) {
            throw ValidationException::withMessages(['scope' => 'An explicit compatible observation scope is required.']);
        }
        $policy = (new ObservationSelectionPolicyRegistry())->knownPolicy($owner, $metric, $policyId, $knowledgeCutoff);
        $candidates = (new ObservationRegistry())->candidatesForCurrency($owner, $assetId, $metric, $currency, $effectiveCutoff, $knowledgeCutoff, true);
        $bySource = [];
        foreach ($candidates as $candidate) {
            if ($candidate['currency'] !== $currency) {
                continue;
            }
            // Registry orders by effective date, known instant and stable revision ID.
            if (isset($bySource[$candidate['source_id']])) {
                continue;
            }
            $age = DateRange::date($candidate['effective_on'])->diff($asOf)->days;
            $candidate['age_days'] = $age;
            $candidate['freshness'] = $age <= (int) $policy->max_age_days ? 'fresh' : 'stale';
            $candidate['rank'] = (int) ($candidate['provenance'] === 'manual' ? $policy->manual_rank : $policy->estimate_rank);
            $candidate['qualified'] = false;
            // Preserve a withdrawn latest source as a tombstone; never resurrect its older values.
            if ($candidate['state'] === 'withdrawn') {
                $candidate['value'] = null;
            }
            $bySource[$candidate['source_id']] = $candidate;
        }
        $ranked = array_values($bySource);
        usort($ranked, function (array $a, array $b) use ($policy): int {
            if ($policy->fresh_first && $a['freshness'] !== $b['freshness']) {
                return $a['freshness'] === 'fresh' ? -1 : 1;
            }
            return ($b['rank'] <=> $a['rank'])
                ?: strcmp($b['effective_on'], $a['effective_on'])
                ?: ((new DateTimeImmutable($b['known_at'])) <=> (new DateTimeImmutable($a['known_at'])))
                ?: strcmp($a['revision_id'], $b['revision_id']);
        });
        $selected = $ranked[0] ?? null;
        $pin = (new ObservationReview())->activePin($owner, $assetId, $metric, $currency, $policyId, $effectiveCutoff, $knowledgeCutoff, $ranked);
        if ($pin !== null) {
            foreach ($ranked as $candidate) {
                if ($candidate['revision_id'] === $pin['revision_id']) {
                    $selected = $candidate;
                    break;
                }
            }
        }
        $discrepancies = [];
        if ($selected !== null && $selected['value'] !== null) {
            foreach ($ranked as $candidate) {
                if ($candidate['revision_id'] === $selected['revision_id']) {
                    continue;
                }
                if ($candidate['rank'] === $selected['rank'] && $candidate['effective_on'] === $selected['effective_on']
                    && $candidate['value'] !== null
                    && $this->comparisonValue($candidate['value']) !== $this->comparisonValue($selected['value'])) {
                    $discrepancies[] = [
                        'selected_revision_id' => $selected['revision_id'], 'other_revision_id' => $candidate['revision_id'],
                    ];
                }
            }
        }
        $discrepancies = (new ObservationReview())->markAcknowledged($owner, $assetId, $metric, $currency, $policyId, $knowledgeCutoff, $discrepancies);
        return [
            'pin' => $pin,
            'policy_id' => $policy->id, 'policy_version' => (int) $policy->version,
            'effective_cutoff' => $effectiveCutoff, 'knowledge_cutoff' => $knowledgeCutoff->format('Y-m-d\TH:i:s.uP'),
            'status' => $selected === null || $selected['value'] === null ? 'unknown' : 'selected',
            'selected' => $selected, 'candidates' => $ranked, 'discrepancies' => $discrepancies,
            'qualified' => false, 'basis' => 'declared_source_preferences',
        ];
    }

    /** Stored decimal grammar is bounded by the registry and database constraints. */
    private function comparisonValue(string $value): string
    {
        if (str_contains($value, '.')) {
            $value = rtrim(rtrim($value, '0'), '.');
        }

        return $value === '-0' ? '0' : $value;
    }
}
