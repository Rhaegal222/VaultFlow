<?php

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Provider-agnostic opportunity qualification; no objectives, trading, or
 * personal financial records required. Fail closed on missing evidence.
 */
final class OpportunityQualificationService
{
    public function qualify(string $asOf, array $candidates, array $riskPolicy): array
    {
        $now = $this->date($asOf);
        $maxRisk = $riskPolicy['max_risk_level'] ?? null;
        $capital = $riskPolicy['deployable_capital_cents'] ?? null;
        $allowed = $riskPolicy['allowed_asset_classes'] ?? null;
        if (!is_int($maxRisk) || $maxRisk < 0 || $maxRisk > 5 ||
            !is_int($capital) || $capital < 0 || !is_array($allowed)) {
            throw new InvalidArgumentException('Invalid opportunity risk policy');
        }

        $results = [];
        foreach ($candidates as $candidate) {
            $id = $candidate['id'] ?? null;
            $class = $candidate['asset_class'] ?? null;
            $risk = $candidate['risk_level'] ?? null;
            $required = $candidate['required_capital_cents'] ?? null;
            $netBenefit = $candidate['estimated_net_benefit_cents'] ?? null;
            $source = $candidate['source_url'] ?? null;
            if (!is_string($id) || $id === '' || !is_string($class) || $class === '' ||
                !is_int($risk) || $risk < 0 || $risk > 5 ||
                !is_int($required) || $required < 0 ||
                !is_int($netBenefit) ||
                !is_string($source) || !filter_var($source, FILTER_VALIDATE_URL) ||
                parse_url($source, PHP_URL_SCHEME) !== 'https') {
                throw new InvalidArgumentException('Malformed opportunity candidate');
            }
            $seen = $this->date($candidate['observed_on'] ?? '');
            $expires = $this->date($candidate['expires_on'] ?? '');
            $age = (int) $seen->diff($now)->format('%r%a');
            $reasons = [];
            if ($age < 0) $reasons[] = 'observation_in_future';
            if ($expires < $now) $reasons[] = 'expired';
            if ($age > ($candidate['max_age_days'] ?? 1)) $reasons[] = 'stale_evidence';
            if (($candidate['evidence_verified'] ?? false) !== true) $reasons[] = 'unverified_evidence';
            if (($candidate['execution_available'] ?? false) !== true) $reasons[] = 'not_executable';
            if ($risk > $maxRisk) $reasons[] = 'risk_exceeds_policy';
            if (!in_array($class, $allowed, true)) $reasons[] = 'asset_class_not_allowed';
            if ($required > $capital) $reasons[] = 'insufficient_deployable_capital';
            if ($netBenefit <= 0) $reasons[] = 'no_positive_net_benefit';

            $results[] = [
                'id' => $id,
                'asset_class' => $class,
                'estimated_net_benefit_cents' => $netBenefit,
                'source_url' => $source,
                'status' => $reasons === [] ? 'actionable_for_review' : 'blocked',
                'reasons' => $reasons,
                'requires_explicit_execution_authorization' => true,
            ];
        }
        usort($results, static fn (array $a, array $b): int =>
            strcmp($a['status'], $b['status']) ?: ($b['estimated_net_benefit_cents'] <=> $a['estimated_net_benefit_cents']));
        return $results;
    }

    private function date(string $value): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Invalid ISO date');
        }
        return $date;
    }
}
