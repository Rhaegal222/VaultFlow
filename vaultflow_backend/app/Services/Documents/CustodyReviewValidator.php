<?php
declare(strict_types=1);

namespace App\Services\Documents;

use Illuminate\Validation\ValidationException;

/** Explicit joint review, with independent cash and custody reconciliation. */
final class CustodyReviewValidator
{
    public function validate(array $payload, array $corrections): array
    {
        if (($payload['ocr_used'] ?? false) || array_diff(array_keys($corrections), ['cash', 'custody']) !== []
            || ! is_array($corrections['cash'] ?? null) || ! is_array($corrections['custody'] ?? null)) {
            $this->fail();
        }
        $original = $payload['fields']['custody'];
        $reviewed = $corrections['custody'];
        if (array_diff(array_keys($reviewed), ['valuation_date', 'total_value_minor', 'positions']) !== []
            || ($original['currency'] ?? null) !== 'EUR'
            || ! is_string($reviewed['valuation_date'] ?? null)
            || ! preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $reviewed['valuation_date'])
            || ! checkdate((int) substr($reviewed['valuation_date'], 5, 2), (int) substr($reviewed['valuation_date'], 8, 2), (int) substr($reviewed['valuation_date'], 0, 4))
            || ! $this->money($reviewed['total_value_minor'] ?? null)
            || ! is_array($reviewed['positions'] ?? null) || ! array_is_list($reviewed['positions'])
            || count($reviewed['positions']) !== count($original['positions'])
            || count($reviewed['positions']) < 1 || count($reviewed['positions']) > 1000) {
            $this->fail();
        }
        $sum = 0;
        $positions = [];
        foreach ($reviewed['positions'] as $index => $position) {
            if (! is_array($position) || array_diff(array_keys($position), ['isin', 'quantity', 'value_minor']) !== []
                || ($position['isin'] ?? null) !== $original['positions'][$index]['isin']
                || ! is_string($position['quantity'] ?? null)
                || ! preg_match('/^[0-9]{1,12}(?:\.[0-9]{1,12})?$/D', $position['quantity'])
                || ! preg_match('/[1-9]/', $position['quantity'])
                || ! $this->money($position['value_minor'] ?? null)) {
                $this->fail();
            }
            $sum += $position['value_minor'];
            if ($sum > ExactMoney::MAX_MINOR) { $this->fail(); }
            $positions[] = array_replace($original['positions'][$index], $position);
        }
        if ($sum !== $reviewed['total_value_minor']) { $this->fail(); }
        // Only this explicit joint path removes the custody guard, after validating
        // every custody position. The original encrypted evidence is unchanged.
        $cashPayload = $payload;
        unset($cashPayload['fields']['custody']);
        $cash = (new StatementCorrectionValidator())->validate($cashPayload, $corrections['cash']);
        return array_replace($cash, ['custody' => ['currency' => 'EUR',
            'valuation_date' => $reviewed['valuation_date'], 'total_value_minor' => $sum, 'positions' => $positions]]);
    }

    private function money(mixed $value): bool
    {
        return is_int($value) && $value >= 0 && $value <= ExactMoney::MAX_MINOR;
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['corrections' => 'Explicit reconciled cash and custody review required.']);
    }
}
