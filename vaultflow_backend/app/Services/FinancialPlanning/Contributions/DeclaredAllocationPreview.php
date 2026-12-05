<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\Contributions;

use InvalidArgumentException;

/** Declared allocation diagnostics only: no ledger, price, identity or action authority. */
final class DeclaredAllocationPreview
{
    public function inspect(array $scope, array $declaration): array
    {
        if (! self::keys($scope, ['owner_id', 'plan_id', 'version', 'as_of', 'currency', 'scale', 'basis'])
            || ! is_int($scope['owner_id']) || $scope['owner_id'] < 1
            || ! self::identifier($scope['plan_id'])
            || ! is_int($scope['version']) || $scope['version'] < 1
            || ! self::date($scope['as_of'])
            || ! is_string($scope['currency']) || preg_match('/^[A-Z]{3}$/D', $scope['currency']) !== 1
            || ! is_int($scope['scale']) || $scope['scale'] < 0 || $scope['scale'] > 8
            || ! in_array($scope['basis'], ['market_value', 'invested_cost'], true)
            || ! self::keys($declaration, ['scope', 'complete', 'rows'])
            || $declaration['scope'] !== $scope
            || ! in_array($declaration['complete'], [true, false, null], true)
            || ! is_array($declaration['rows']) || ! array_is_list($declaration['rows'])
            || count($declaration['rows']) > 128) {
            throw new InvalidArgumentException('Invalid declared allocation scope.');
        }

        $rows = [];
        $sum = $known = 0;
        foreach ($declaration['rows'] as $row) {
            if (! is_array($row) || ! self::keys($row, ['instrument_id', 'basis', 'amount_minor'])
                || ! self::identifier($row['instrument_id']) || isset($rows[$row['instrument_id']])
                || $row['basis'] !== $scope['basis']
                || ($row['amount_minor'] !== null && ! self::amount($row['amount_minor']))) {
                throw new InvalidArgumentException('Invalid declared allocation row.');
            }
            $rows[$row['instrument_id']] = $row;
            if ($row['amount_minor'] !== null) {
                $sum += (int) $row['amount_minor'];
                $known++;
            }
        }

        // Even an empty list is zero only with an explicit complete declaration.
        $complete = $declaration['complete'] === true && $known === count($rows);
        $total = $complete ? (string) $sum : null;
        ksort($rows, SORT_STRING);
        foreach ($rows as &$row) {
            $row['declared_share'] = $complete && $sum > 0
                ? ['numerator' => $row['amount_minor'], 'denominator' => $total] : null;
        }
        unset($row);

        return [
            'schema' => 'declared_allocation_preview.v1',
            'status' => ! $complete ? 'unknown' : ($sum === 0 ? 'declared_zero' : 'declared_complete'),
            'as_of' => $scope['as_of'],
            'basis' => $scope['basis'],
            'currency' => $scope['currency'],
            'scale' => $scope['scale'],
            'rows' => array_values($rows),
            'known_row_count' => $known,
            'declared_total_minor' => $total,
            'actual_total_minor' => null,
            'coverage_verified' => false,
            'owned_resources_verified' => false,
            'qualified' => false,
            'action_authority' => false,
        ];
    }

    private static function keys(array $value, array $keys): bool
    {
        return count($value) === count($keys) && array_diff($keys, array_keys($value)) === [];
    }

    private static function identifier(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,47}$/D', $value) === 1;
    }

    private static function amount(mixed $value): bool
    {
        // 128 unsigned amounts of at most 16 digits fit signed 64-bit.
        return is_string($value) && preg_match('/^(0|[1-9][0-9]{0,15})$/D', $value) === 1;
    }

    private static function date(mixed $value): bool
    {
        return is_string($value) && preg_match('/^([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})$/D', $value, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
