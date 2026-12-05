<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\Contributions;

use InvalidArgumentException;

/** Declared monthly count arithmetic only; no reservation, cancellation or order authority. */
final class DeclaredExtraFrequencyPreview
{
    public function inspect(string $period, string $asOf, ?int $limit, ?int $activeCount, ?bool $complete): array
    {
        if (! self::date($period.'-01') || ! self::date($asOf)
            || substr($asOf, 0, 7) !== $period
            || ($limit !== null && ($limit < 0 || $limit > 10000))
            || ($activeCount !== null && ($activeCount < 0 || $activeCount > 10000))) {
            throw new InvalidArgumentException('Invalid declared frequency scope or count.');
        }

        $remaining = $limit !== null && $activeCount !== null && $complete === true
            ? $limit - $activeCount : null;
        $status = match (true) {
            $remaining === null => 'unknown',
            $remaining < 0 => 'declared_exceeded',
            $remaining === 0 => 'declared_exhausted',
            default => 'declared_remaining',
        };

        return [
            'schema' => 'declared_extra_frequency_preview.v1',
            'period' => $period,
            'as_of' => $asOf,
            'status' => $status,
            'declared_limit' => $limit,
            'declared_active_count' => $activeCount,
            'declared_remaining_count' => $remaining,
            'diagnostic_remaining_count' => $remaining === null ? null : max(0, $remaining),
            'frequency_verified' => false,
            'eligible' => null,
            'proposed_extra_minor' => null,
            'qualified' => false,
            'action_authority' => false,
        ];
    }

    private static function date(string $value): bool
    {
        return preg_match('/^([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})$/D', $value, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
