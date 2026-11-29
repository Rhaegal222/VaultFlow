<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\NormalizedStatement;
use App\Data\Documents\StatementMovement;
use App\Data\Documents\StatementValidation;
use DateTimeImmutable;

final class StatementValidator
{
    public function validate(NormalizedStatement $statement): StatementValidation
    {
        $errors = [];
        $missing = [];
        $credits = $debits = 0;
        $balance = $statement->openingMinor;
        if (! preg_match('/^[A-Z]{3}$/D', $statement->currency)) {
            $errors[] = 'invalid_currency';
        }
        foreach (['periodStart', 'periodEnd', 'openingMinor', 'closingMinor'] as $field) {
            if ($statement->$field === null) {
                $missing[] = $field;
            }
        }
        foreach (['periodStart', 'periodEnd'] as $field) {
            if ($statement->$field !== null && ! $this->validDate($statement->$field)) {
                $errors[] = 'invalid_'.$field;
            }
        }
        if ($statement->periodStart !== null && $statement->periodEnd !== null && $statement->periodStart > $statement->periodEnd) {
            $errors[] = 'invalid_period';
        }
        foreach (['openingMinor', 'closingMinor', 'declaredCreditsMinor', 'declaredDebitsMinor'] as $field) {
            $value = $statement->$field;
            if ($value !== null && ($value < -ExactMoney::MAX_MINOR || $value > ExactMoney::MAX_MINOR ||
                (str_starts_with($field, 'declared') && $value < 0))) {
                $errors[] = 'invalid_'.$field;
            }
        }
        if (count($statement->movements) > 10000 || $errors !== []) {
            if (count($statement->movements) > 10000) {
                $errors[] = 'movement_limit';
            }
            return new StatementValidation($errors, $missing, null, 0, 0);
        }
        $seen = [];
        $previous = null;
        $previousDate = null;
        foreach ($statement->movements as $i => $movement) {
            if (! $movement instanceof StatementMovement) {
                $errors[] = 'invalid_row:'.$i;
                continue;
            }
            $key = $movement->page.':'.$movement->row;
            if ($movement->page < 1 || $movement->row < 1 || isset($seen[$key])) {
                $errors[] = 'invalid_provenance:'.$i;
            }
            $seen[$key] = true;
            if ($previous !== null && [$movement->page, $movement->row] <= $previous) {
                $errors[] = 'invalid_row_order:'.$i;
            }
            $previous = [$movement->page, $movement->row];
            if (! $this->validDate($movement->bookingDate) ||
                ($movement->valueDate !== null && ! $this->validDate($movement->valueDate)) ||
                ($statement->periodStart !== null && $movement->bookingDate < $statement->periodStart) ||
                ($statement->periodEnd !== null && $movement->bookingDate > $statement->periodEnd)) {
                $errors[] = 'invalid_date:'.$i;
            }
            if ($this->validDate($movement->bookingDate)) {
                if ($previousDate !== null && $movement->bookingDate < $previousDate) {
                    $errors[] = 'invalid_booking_order:'.$i;
                }
                $previousDate = $movement->bookingDate;
            }
            if ($movement->currency !== $statement->currency || trim($movement->description) === '') {
                $errors[] = 'invalid_movement:'.$i;
            }
            $amount = $movement->amountMinor;
            if ($amount === 0 || $amount < -ExactMoney::MAX_MINOR || $amount > ExactMoney::MAX_MINOR) {
                $errors[] = 'invalid_amount:'.$i;
                continue;
            }
            $credits += max(0, $amount);
            $debits += max(0, -$amount);
            if ($balance !== null) {
                $balance += $amount;
                if ($movement->runningBalanceMinor !== null && $movement->runningBalanceMinor !== $balance) {
                    $errors[] = 'running_balance_mismatch:'.$i;
                }
            } elseif ($movement->runningBalanceMinor !== null) {
                $missing[] = 'opening_balance_for_running_check';
            }
        }
        if ($credits > ExactMoney::MAX_MINOR || $debits > ExactMoney::MAX_MINOR
            || ($balance !== null && abs($balance) > ExactMoney::MAX_MINOR)) {
            $errors[] = 'computed_amount_limit';
        }
        if ($statement->closingMinor !== null && $balance !== null && $statement->closingMinor !== $balance) {
            $errors[] = 'closing_balance_mismatch';
        }
        foreach (['credits' => [$statement->declaredCreditsMinor, $credits], 'debits' => [$statement->declaredDebitsMinor, $debits]] as $kind => [$declared, $computed]) {
            if ($declared !== null && $declared !== $computed) {
                $errors[] = $kind.'_total_mismatch';
            }
        }

        return new StatementValidation($errors, array_values(array_unique($missing)), $balance, $credits, $debits);
    }

    private function validDate(string $value): bool
    {
        if (! preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value)) {
            return false;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value && substr($value, 0, 4) !== '0000';
    }
}
