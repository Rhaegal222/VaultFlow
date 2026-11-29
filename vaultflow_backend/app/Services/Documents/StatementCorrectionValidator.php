<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\NormalizedStatement;
use App\Data\Documents\StatementMovement;
use Illuminate\Validation\ValidationException;

/** Bounded edits to recognized cash statement evidence. No insertion or deletion of movements. */
final class StatementCorrectionValidator
{
    public function validate(array $payload, array $corrections): array
    {
        if (isset($payload['fields']['custody']) || ($payload['ocr_used'] ?? false) || ! is_array($payload['fields']['statement'] ?? null)) {
            $this->fail();
        }
        $original = $payload['fields']['statement'];
        $statement = $original;
        $allowed = ['openingMinor', 'closingMinor', 'declaredCreditsMinor', 'declaredDebitsMinor',
            'periodStart', 'periodEnd', 'movements'];
        if (array_diff(array_keys($corrections), $allowed) !== []) {
            $this->fail();
        }
        foreach ($corrections as $key => $value) {
            if ($key === 'movements') {
                continue;
            }
            if (str_ends_with($key, 'Minor')) {
                $this->money($value);
                if (str_starts_with($key, 'declared') && $value < 0) {
                    $this->fail();
                }
            } elseif (! is_string($value)) {
                $this->fail();
            }
            $statement[$key] = $value;
        }
        if (array_key_exists('movements', $corrections)) {
            $edits = $corrections['movements'];
            if (! is_array($edits) || ! array_is_list($edits) || count($edits) < 1 || count($edits) > 100) {
                $this->fail();
            }
            $seen = [];
            foreach ($edits as $edit) {
                if (! is_array($edit) || ! is_int($edit['index'] ?? null)
                    || ! isset($statement['movements'][$edit['index']]) || isset($seen[$edit['index']])) {
                    $this->fail();
                }
                $index = $edit['index'];
                $seen[$index] = true;
                unset($edit['index']);
                if ($edit === [] || array_diff(array_keys($edit), ['bookingDate', 'valueDate', 'amountMinor', 'runningBalanceMinor']) !== []) {
                    $this->fail();
                }
                foreach ($edit as $key => $value) {
                    if (str_ends_with($key, 'Minor')) {
                        $this->money($value);
                        // Preserve buy/sell direction, and never permit converting a debit into a credit.
                        if ($key === 'amountMinor' && ($value === 0 || ($value > 0) !== ($original['movements'][$index]['amountMinor'] > 0))) {
                            $this->fail();
                        }
                    } elseif (! is_string($value)) {
                        $this->fail();
                    }
                    $statement['movements'][$index][$key] = $value;
                }
            }
        }
        foreach (['openingMinor', 'closingMinor', 'declaredCreditsMinor', 'declaredDebitsMinor'] as $key) {
            $this->money($statement[$key] ?? null);
        }
        try {
            $movements = array_map(static fn (array $row) => new StatementMovement(...$row), $statement['movements']);
            $normalized = new NormalizedStatement($statement['currency'], $statement['periodStart'], $statement['periodEnd'],
                $statement['openingMinor'], $statement['closingMinor'], $statement['declaredCreditsMinor'],
                $statement['declaredDebitsMinor'], $movements);
            $result = (new StatementValidator())->validate($normalized);
        } catch (\Throwable) {
            $this->fail();
        }
        if (! $result->balances()) {
            $this->fail();
        }
        return ['statement' => $statement, 'validation' => $result];
    }

    private function money(mixed $value): void
    {
        if (! is_int($value) || $value < -ExactMoney::MAX_MINOR || $value > ExactMoney::MAX_MINOR) {
            $this->fail();
        }
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['corrections' => 'Statement correction is invalid or does not balance.']);
    }
}
