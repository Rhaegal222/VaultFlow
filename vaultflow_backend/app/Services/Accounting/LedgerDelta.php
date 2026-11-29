<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Reconciliation\MinorAmount;
use InvalidArgumentException;
use OverflowException;

/** Pure BR-01 arithmetic. Does not authorize, persist or post an operation. */
final class LedgerDelta
{
    public function deposit(MinorAmount $amount): MinorAmount
    {
        if ($amount->minor <= 0) {
            throw new InvalidArgumentException('A positive operation amount is required.');
        }

        return $amount;
    }

    public function withdrawal(MinorAmount $amount): MinorAmount
    {
        return $this->reverse($this->deposit($amount));
    }

    public function reverse(MinorAmount $delta): MinorAmount
    {
        return new MinorAmount(-$delta->minor, $delta->currency, $delta->scale);
    }

    public function set(MinorAmount $current, MinorAmount $target): MinorAmount
    {
        $this->assertCompatible($current, $target);

        return $this->checked(bcsub((string) $target->minor, (string) $current->minor, 0), $current);
    }

    public function apply(MinorAmount $current, MinorAmount $delta): MinorAmount
    {
        $this->assertCompatible($current, $delta);

        return $this->checked(bcadd((string) $current->minor, (string) $delta->minor, 0), $current);
    }

    /** Two account deltas in one currency, not an FX exchange. */
    public function transfer(string $source, string $destination, MinorAmount $sourceBalance, MinorAmount $destinationBalance, MinorAmount $amount): array
    {
        if (trim($source) === '' || trim($destination) === '' || $source === $destination) {
            throw new InvalidArgumentException('Distinct account identities are required.');
        }
        $this->assertCompatible($sourceBalance, $destinationBalance);
        $this->assertCompatible($sourceBalance, $amount);
        $outflow = $this->withdrawal($amount);
        $inflow = $this->deposit($amount);
        // Preflight both projected balances before returning either delta.
        $this->apply($sourceBalance, $outflow);
        $this->apply($destinationBalance, $inflow);

        return ['outflow' => $outflow, 'inflow' => $inflow];
    }

    private function assertCompatible(MinorAmount $left, MinorAmount $right): void
    {
        if (! $left->compatibleWith($right)) {
            throw new InvalidArgumentException('Incompatible currency or scale.');
        }
    }

    private function checked(string $value, MinorAmount $basis): MinorAmount
    {
        if (bccomp($value, (string) PHP_INT_MAX, 0) > 0 || bccomp($value, (string) -PHP_INT_MAX, 0) < 0) {
            throw new OverflowException('Ledger amount exceeds the supported minor-unit range.');
        }

        return new MinorAmount((int) $value, $basis->currency, $basis->scale);
    }
}
