<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\Contributions;

use InvalidArgumentException;

/** Bounded, declared-only schedule and budget preview. No broker, ledger or write authority. */
final class ContributionPlanService
{
    /**
     * All rows and amounts are caller declarations, not authenticated evidence.
     * Each occurrence is explicit; no implicit recurrence, currency conversion or execution.
     */
    public function inspect(int $ownerId, string $planId, int $version, string $period,
        string $asOf, string $currency, int $scale, array $schedule, array $observations, array $budget): array
    {
        if ($ownerId < 1 || ! self::identifier($planId) || $version < 1
            || ! self::date($period.'-01') || ! self::date($asOf)
            || ! preg_match('/^[A-Z]{3}$/D', $currency) || $scale < 0 || $scale > 8
            || ! array_is_list($schedule) || count($schedule) > 128
            || ! array_is_list($observations) || count($observations) > count($schedule)) {
            throw new InvalidArgumentException('Invalid contribution plan scope.');
        }
        $scope = [$ownerId, $planId, $version, $period, $currency, $scale];
        $slots = [];
        foreach ($schedule as $slot) {
            if (! is_array($slot) || ! self::keys($slot, ['slot_id', 'due_on', 'planned_minor'])
                || ! is_string($slot['slot_id']) || ! self::identifier($slot['slot_id'])
                || ! is_string($slot['due_on']) || ! self::date($slot['due_on'])
                || substr($slot['due_on'], 0, 7) !== $period
                || ! self::amount($slot['planned_minor']) || $slot['planned_minor'] === '0'
                || isset($slots[$slot['slot_id']])) {
                throw new InvalidArgumentException('Invalid contribution schedule.');
            }
            $slots[$slot['slot_id']] = [
                'slot_id' => $slot['slot_id'], 'due_on' => $slot['due_on'], 'planned_minor' => $slot['planned_minor'],
            ];
        }
        uasort($slots, static fn (array $a, array $b): int => [$a['due_on'], $a['slot_id']] <=> [$b['due_on'], $b['slot_id']]);
        $scheduleDigest = hash('sha256', json_encode([$scope, array_values($slots)], JSON_THROW_ON_ERROR));
        $indexed = [];
        $evidenceIds = [];
        foreach ($observations as $row) {
            if (! is_array($row) || ! self::keys($row, [
                'scope', 'schedule_digest', 'slot_id', 'as_of', 'recorded_minor', 'confirmed_minor', 'evidence_digest',
            ]) || $row['scope'] !== $scope || $row['schedule_digest'] !== $scheduleDigest || $row['as_of'] !== $asOf
                || ! is_string($row['slot_id']) || ! isset($slots[$row['slot_id']])
                || isset($indexed[$row['slot_id']])
                || ! self::nullableAmount($row['recorded_minor']) || ! self::nullableAmount($row['confirmed_minor'])
                || ! is_string($row['evidence_digest']) || ! preg_match('/^[a-f0-9]{64}$/D', $row['evidence_digest'])
                || isset($evidenceIds[$row['evidence_digest']])) {
                throw new InvalidArgumentException('Invalid contribution observation scope.');
            }
            $indexed[$row['slot_id']] = $row;
            $evidenceIds[$row['evidence_digest']] = true;
        }
        $rows = [];
        $planned = $recorded = $confirmed = $recordedCount = $confirmedCount = 0;
        $nextDue = null;
        foreach ($slots as $id => $slot) {
            $row = $indexed[$id] ?? null;
            $r = $row['recorded_minor'] ?? null;
            $c = $row['confirmed_minor'] ?? null;
            $p = (int) $slot['planned_minor'];
            $planned += $p;
            if ($r !== null) {
                $recorded += (int) $r;
                $recordedCount++;
            }
            if ($c !== null) {
                $confirmed += (int) $c;
                $confirmedCount++;
            }
            $due = $slot['due_on'];
            $calendar = $due < $asOf ? 'past_due_date' : ($due === $asOf ? 'due_today' : 'future');
            // Unknown confirmation never becomes a proven missed payment.
            $state = match (true) {
                $c === null => 'unknown',
                (int) $c > $p => 'declared_excess',
                (int) $c === $p => 'declared_complete',
                $due < $asOf => 'declared_overdue',
                (int) $c > 0 => 'declared_partial',
                default => 'declared_pending',
            };
            if ($due >= $asOf && ($c === null || (int) $c < $p) && $nextDue === null) {
                $nextDue = $due;
            }
            $rows[] = $slot + [
                'calendar_status' => $calendar, 'confirmation_status' => $state,
                'declared_recorded_minor' => $r, 'declared_confirmed_minor' => $c,
                'evidence_digest' => $row['evidence_digest'] ?? null,
                'actual_status_verified' => false,
            ];
        }
        $count = count($rows);

        return [
            'schema' => 'contribution_plan_preview.v1', 'status' => 'held',
            'version' => $version, 'period' => $period, 'as_of' => $asOf,
            'currency' => $currency, 'scale' => $scale,
            'schedule_digest' => $scheduleDigest,
            'occurrences' => $rows, 'next_due_candidate' => $nextDue,
            'planned_minor' => (string) $planned,
            'declared_recorded_minor' => $count > 0 && $recordedCount === $count ? (string) $recorded : null,
            'declared_confirmed_minor' => $count > 0 && $confirmedCount === $count ? (string) $confirmed : null,
            'recorded_observation_count' => $recordedCount, 'confirmed_observation_count' => $confirmedCount,
            'actual_total_minor' => null, 'budget' => $this->budget($scope, $asOf, $budget),
            'provenance_verified' => false, 'owned_resources_verified' => false,
            'qualified' => false, 'action_authority' => false,
        ];
    }

    private function budget(array $scope, string $asOf, array $budget): array
    {
        if (! self::keys($budget, ['scope', 'as_of', 'cap_minor', 'committed_extra_minor',
            'liquid_minor', 'protected_reserve_minor', 'other_reserved_minor'])
            || $budget['scope'] !== $scope || $budget['as_of'] !== $asOf) {
            throw new InvalidArgumentException('Invalid contribution budget scope.');
        }
        foreach (['cap_minor', 'committed_extra_minor', 'liquid_minor', 'protected_reserve_minor', 'other_reserved_minor'] as $key) {
            if (! self::nullableAmount($budget[$key])) {
                throw new InvalidArgumentException('Invalid contribution budget amount.');
            }
        }
        $remaining = $budget['cap_minor'] === null || $budget['committed_extra_minor'] === null ? null
            : (int) $budget['cap_minor'] - (int) $budget['committed_extra_minor'];
        $free = $budget['liquid_minor'] === null || $budget['protected_reserve_minor'] === null || $budget['other_reserved_minor'] === null
            ? null : (int) $budget['liquid_minor'] - (int) $budget['protected_reserve_minor'] - (int) $budget['other_reserved_minor'];
        $ceiling = $remaining === null || $free === null ? null : max(0, min($remaining, $free));

        return [
            'declared_remaining_minor' => $remaining === null ? null : (string) $remaining,
            'declared_unreserved_minor' => $free === null ? null : (string) $free,
            'diagnostic_ceiling_minor' => $ceiling === null ? null : (string) $ceiling,
            'budget_status' => $remaining === null ? 'unknown' : ($remaining < 0 ? 'exceeded' : ($remaining === 0 ? 'exhausted' : 'declared_remaining')),
            'reserve_status' => $free === null ? 'unknown' : ($free < 0 ? 'breached' : 'declared_covered'),
            'proposed_extra_minor' => null,
            'eligibility_status' => 'held_market_frequency_and_authority_unproven',
        ];
    }

    private static function keys(array $value, array $keys): bool
    {
        return count($value) === count($keys) && array_diff($keys, array_keys($value)) === [];
    }

    private static function identifier(string $value): bool
    {
        return preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,47}$/D', $value) === 1;
    }

    private static function amount(mixed $value): bool
    {
        // At most 16 digits; 128 rows sum safely within signed 64-bit.
        return is_string($value) && preg_match('/^(0|[1-9][0-9]{0,15})$/D', $value) === 1;
    }

    private static function nullableAmount(mixed $value): bool
    {
        return $value === null || self::amount($value);
    }

    private static function date(string $value): bool
    {
        return preg_match('/^([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})$/D', $value, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
