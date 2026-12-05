<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\Strategies;

use InvalidArgumentException;

/** Pure ordered checklist projection. No account lookup, source authority or posting. */
final class StrategyWorkflowService
{
    /** @param list<DeclaredStrategyStepEvidence> $evidence */
    public function inspectMonth(StrategyPortableDefinition $definition, int $ownerId, string $strategyId,
        int $version, string $period, array $evidence): array
    {
        if (! DeclaredStrategyStepEvidence::validPeriod($period)) {
            throw new InvalidArgumentException('Invalid strategy period.');
        }
        $digest = hash('sha256', $definition->export());
        $byPeriod = $this->index($definition, $ownerId, $strategyId, $version, $digest, [$period], $evidence);

        return $this->month($definition, $version, $digest, $period, $byPeriod[$period] ?? []);
    }

    /** Annual diagnostic for one pinned definition version only; missing months stay unknown. */
    public function inspectYear(StrategyPortableDefinition $definition, int $ownerId, string $strategyId,
        int $version, int $year, array $evidence): array
    {
        if ($year < 1000 || $year > 9999) {
            throw new InvalidArgumentException('Invalid strategy year.');
        }
        $periods = array_map(static fn (int $month): string => sprintf('%04d-%02d', $year, $month), range(1, 12));
        $digest = hash('sha256', $definition->export());
        $byPeriod = $this->index($definition, $ownerId, $strategyId, $version, $digest, $periods, $evidence);
        $months = [];
        foreach ($periods as $period) {
            $months[] = $this->month($definition, $version, $digest, $period, $byPeriod[$period] ?? []);
        }

        return [
            'schema' => 'strategy_year_preview.v1',
            'status' => 'held',
            'version' => $version,
            'definition_digest' => $digest,
            'year' => $year,
            'months' => $months,
            'months_with_complete_declared_checklist' => count(array_filter($months,
                static fn (array $month): bool => $month['checklist_status'] === 'declared_complete')),
            'months_with_unknown_checklist' => count(array_filter($months,
                static fn (array $month): bool => $month['checklist_status'] === 'unknown')),
            'annual_actual_completion' => null,
            'history_completeness_proven' => false,
            'qualified' => false,
            'action_authority' => false,
        ];
    }

    private function index(StrategyPortableDefinition $definition, int $ownerId, string $strategyId, int $version,
        string $digest, array $periods, array $evidence): array
    {
        if ($ownerId < 1 || ! DeclaredStrategyStepEvidence::identifier($strategyId) || $version < 1
            || ! array_is_list($evidence) || count($evidence) > count($periods) * count($definition->steps)) {
            throw new InvalidArgumentException('Invalid strategy workflow scope.');
        }
        $steps = array_column($definition->steps, null, 'step_key');
        $result = [];
        foreach ($evidence as $row) {
            if (! $row instanceof DeclaredStrategyStepEvidence || $row->ownerId !== $ownerId
                || $row->strategyId !== $strategyId || $row->version !== $version
                || ! hash_equals($digest, $row->definitionDigest) || ! in_array($row->period, $periods, true)
                || ! isset($steps[$row->stepKey]) || $steps[$row->stepKey]['amount_source'] !== $row->amountSource
                || isset($result[$row->period][$row->stepKey])) {
                throw new InvalidArgumentException('Inconsistent strategy step evidence scope.');
            }
            $step = $steps[$row->stepKey];
            if ($row->amountSource === 'CUSTOM' && $row->amountMinor !== null
                && ($row->amountMinor !== $step['custom_amount_minor'] || $row->currency !== $step['currency'])) {
                throw new InvalidArgumentException('Inconsistent strategy custom declaration.');
            }
            $result[$row->period][$row->stepKey] = $row;
        }

        return $result;
    }

    private function month(StrategyPortableDefinition $definition, int $version, string $digest, string $period,
        array $evidence): array
    {
        $steps = [];
        $priorChecked = true;
        $checkedPrefix = $unknown = 0;
        $outOfOrder = false;
        foreach ($definition->steps as $index => $step) {
            $row = $evidence[$step['step_key']] ?? null;
            $state = $row?->checklistState ?? 'unknown';
            $eligible = $priorChecked;
            if ($state === 'unknown') {
                $unknown++;
            }
            if ($state === 'checked' && $eligible) {
                $checkedPrefix++;
            } elseif ($state === 'checked') {
                $outOfOrder = true;
            }
            $priorChecked = $eligible && $state === 'checked';
            $amount = $row?->amountMinor;
            $suggestion = $eligible && $amount !== null && ! str_starts_with($amount, '-') ? $amount : null;
            $steps[] = [
                'step_key' => $step['step_key'], 'order' => $index + 1,
                'type' => $step['type'], 'amount_source' => $step['amount_source'],
                'checklist_state' => $state,
                'predecessors_declared_checked' => $eligible,
                'declared_amount_minor' => $amount,
                'declared_currency' => $row?->currency,
                'declared_scale' => $row?->scale,
                'suggested_minor' => $suggestion,
                'suggestion_status' => ! $eligible ? 'predecessor_held'
                    : ($amount === null ? 'unknown' : ($suggestion === null ? 'negative_held' : 'declared_only')),
                'evidence_digest' => $row?->evidenceDigest,
                'approved_minor' => null,
                'recorded_minor' => null,
                'externally_confirmed_minor' => null,
            ];
        }
        $total = count($steps);
        $status = match (true) {
            $total === 0 => 'not_applicable',
            $outOfOrder => 'inconsistent_order',
            $unknown > 0 => 'unknown',
            $checkedPrefix === $total => 'declared_complete',
            default => 'declared_incomplete',
        };

        return [
            'schema' => 'strategy_month_preview.v1', 'status' => 'held',
            'version' => $version, 'definition_digest' => $digest, 'period' => $period,
            'checklist_status' => $status, 'steps' => $steps,
            'step_count' => $total, 'ordered_checked_count' => $checkedPrefix,
            'unknown_step_count' => $unknown, 'actual_completion' => null,
            'owned_resources_verified' => false, 'provenance_verified' => false,
            'qualified' => false, 'action_authority' => false,
        ];
    }
}
