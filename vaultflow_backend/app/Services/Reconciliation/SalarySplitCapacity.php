<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Services\Documents\ExactMoney;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Arithmetic only, for explicitly reviewed allocations of one credit.
 * Inputs must come from an independently verified, locked evidence scope.
 * Not a matcher, reservation, authorization, write command or posting port.
 */
final class SalarySplitCapacity
{
    /**
     * @param list<array{obligation_id: string, residual_minor: int, amount_minor: int}> $allocations
     * @return array{allocated_minor: int, remaining_credit_minor: int, allocations: list<array{obligation_id: string, amount_minor: int, remaining_obligation_minor: int}>}
     */
    public function evaluate(mixed $creditMinor, mixed $alreadyAllocatedMinor, array $allocations): array
    {
        if (! $this->money($creditMinor) || $creditMinor === 0
            || ! $this->money($alreadyAllocatedMinor) || $alreadyAllocatedMinor > $creditMinor
            || ! array_is_list($allocations) || $allocations === [] || count($allocations) > 100) {
            $this->fail();
        }

        $remaining = $creditMinor - $alreadyAllocatedMinor;
        $results = [];
        foreach ($allocations as $entry) {
            if (! is_array($entry) || count($entry) !== 3
                || ! is_string($entry['obligation_id'] ?? null)
                || ! Str::isUuid($entry['obligation_id'])
                || ! $this->money($entry['residual_minor'] ?? null)
                || ! $this->money($entry['amount_minor'] ?? null)) {
                $this->fail();
            }
            $id = strtolower($entry['obligation_id']);
            $amount = $entry['amount_minor'];
            $residual = $entry['residual_minor'];
            if (isset($results[$id]) || $amount === 0 || $amount > $residual || $amount > $remaining) {
                $this->fail();
            }
            $remaining -= $amount;
            $results[$id] = [
                'obligation_id' => $id,
                'amount_minor' => $amount,
                'remaining_obligation_minor' => $residual - $amount,
            ];
        }
        ksort($results, SORT_STRING);

        return [
            'allocated_minor' => $creditMinor - $alreadyAllocatedMinor - $remaining,
            'remaining_credit_minor' => $remaining,
            'allocations' => array_values($results),
        ];
    }

    private function money(mixed $value): bool
    {
        return is_int($value) && $value >= 0 && $value <= ExactMoney::MAX_MINOR;
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['salary' => 'A bounded explicit allocation within known receipt and obligation capacity is required.']);
    }
}
