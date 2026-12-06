<?php

declare(strict_types=1);

namespace App\Services\Alerts;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Pure internal comparison of trusted P3 monthly actual evidence.
 * Never bind this directly to a client payload. No notification or resolution authority.
 */
final class MonthlyActualAlertEvaluator
{
    /** No implicit threshold, direction, account scope, period, or denomination. */
    public function evaluate(array $rule, ?array $evidence): array
    {
        $scope = $this->scope($rule);
        $threshold = $rule['threshold_minor'] ?? null;
        $operator = $rule['operator'] ?? null;
        if (! $this->integer($threshold) || ! in_array($operator, ['lt', 'lte', 'eq', 'gte', 'gt'], true)) {
            throw new InvalidArgumentException('Invalid explicit monthly alert comparison.');
        }

        // Null denotes unavailable producer evidence, not an observed zero.
        if ($evidence === null) {
            return $this->result('error', null);
        }
        try {
            $observedScope = $this->scope($evidence);
        } catch (InvalidArgumentException) {
            return $this->result('error', null);
        }
        if (($evidence['contract'] ?? null) !== 'scoped_monthly_actual_alert_evidence_v1'
            || $scope !== $observedScope
            || ($evidence['scope_is_owner_wide'] ?? null) !== false
            || ($evidence['posting_authority'] ?? null) !== false
            || ($evidence['notification_authority'] ?? null) !== false
            || ! array_key_exists('value_minor', $evidence)
            || ! is_array($evidence['blockers'] ?? null)) {
            return $this->result('error', null);
        }

        $state = $evidence['status'] ?? null;
        $value = $evidence['value_minor'];
        if (in_array($state, ['unknown', 'stale'], true)) {
            return $value === null && $evidence['blockers'] !== []
                ? $this->result($state, null)
                : $this->result('error', null);
        }
        if ($state !== 'known' || ! $this->integer($value) || $evidence['blockers'] !== []
            || ! $this->currentAttestations($evidence['attestations'] ?? null, $scope['required_asset_ids'])) {
            return $this->result('error', null);
        }

        $order = bccomp($value, $threshold, 0);
        $matches = match ($operator) {
            'lt' => $order < 0, 'lte' => $order <= 0, 'eq' => $order === 0,
            'gte' => $order >= 0, 'gt' => $order > 0,
        };

        return $this->result('known', $matches);
    }

    private function scope(array $data): array
    {
        $metric = $data['metric'] ?? null;
        $month = $data['month'] ?? null;
        $currency = $data['currency'] ?? null;
        $scale = $data['scale'] ?? null;
        $ids = $data['required_asset_ids'] ?? null;
        if (! in_array($metric, ['income_minor', 'net_expense_minor', 'savings_minor'], true)
            || ! is_string($month) || ! preg_match('/^(?!0000)[0-9]{4}-(0[1-9]|1[0-2])$/D', $month)
            || ! is_string($currency) || ! preg_match('/^[A-Z]{3}$/D', $currency)
            || ! is_int($scale) || $scale < 0 || $scale > 18
            || ! is_array($ids) || ! array_is_list($ids) || count($ids) < 1 || count($ids) > 50) {
            throw new InvalidArgumentException('Invalid monthly alert scope.');
        }
        foreach ($ids as $id) {
            if (! is_string($id) || ! preg_match('/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/D', $id)) {
                throw new InvalidArgumentException('Invalid monthly alert account scope.');
            }
        }
        $sorted = $ids;
        sort($sorted, SORT_STRING);
        $start = $month.'-01';
        $end = (new DateTimeImmutable($start))->modify('last day of this month')->format('Y-m-d');
        if ($sorted !== $ids || count(array_unique($ids, SORT_STRING)) !== count($ids)
            || ($data['period'] ?? null) !== ['start' => $start, 'end' => $end]) {
            throw new InvalidArgumentException('Invalid monthly alert period or scope.');
        }

        return ['metric' => $metric, 'month' => $month, 'period' => $data['period'],
            'currency' => $currency, 'scale' => $scale, 'required_asset_ids' => $ids];
    }

    private function currentAttestations(mixed $rows, array $ids): bool
    {
        if (! is_array($rows) || ! array_is_list($rows) || count($rows) !== count($ids)) {
            return false;
        }
        foreach ($rows as $i => $row) {
            if (! is_array($row) || ($row['asset_id'] ?? null) !== $ids[$i]
                || ($row['current_validity'] ?? null) !== 'current'
                || ! is_string($row['attestation_id'] ?? null) || $row['attestation_id'] === ''
                || ! is_string($row['attestation_digest'] ?? null)
                || ! preg_match('/^[0-9a-f]{64}$/D', $row['attestation_digest'])) {
                return false;
            }
        }

        return true;
    }

    private function integer(mixed $value): bool
    {
        return is_string($value) && strlen($value) <= 129
            && preg_match('/^(?:0|-?[1-9][0-9]{0,127})$/D', $value) === 1;
    }

    private function result(string $status, ?bool $matches): array
    {
        return ['contract' => 'monthly_actual_alert_comparison_v1', 'evidence_status' => $status,
            'matches' => $matches, 'posting_authority' => false, 'notification_authority' => false,
            'resolution_authority' => false];
    }
}
