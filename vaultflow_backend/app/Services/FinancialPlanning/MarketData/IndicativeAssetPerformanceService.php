<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use App\Data\Reconciliation\MinorAmount;
use InvalidArgumentException;

/** Pure planning estimates. No cost-basis allocation policy, tax, holdings lookup or ledger writes. */
final class IndicativeAssetPerformanceService
{
    private const FLAGS = ['qualified' => false, 'qualified_amount' => null, 'posting_authority' => false];

    /** Long-only comparable supplied minor-unit values; no inferred basis or FX. */
    public function performance(?MinorAmount $marketValue, ?MinorAmount $costBasis,
        string $currency, int $scale, int $percentScale): array
    {
        new MinorAmount(0, $currency, $scale);
        if ($percentScale < 0 || $percentScale > 12) {
            throw new InvalidArgumentException('Invalid percentage precision.');
        }
        foreach ([$marketValue, $costBasis] as $amount) {
            if ($amount !== null && ($amount->minor < 0 || $amount->currency !== $currency || $amount->scale !== $scale)) {
                throw new InvalidArgumentException('Performance requires comparable nonnegative declared amounts.');
            }
        }
        $gain = $marketValue === null || $costBasis === null ? null
            : bcsub((string) $marketValue->minor, (string) $costBasis->minor, 0);
        $percent = null;
        if ($gain !== null && $costBasis->minor > 0) {
            $numerator = bcmul($gain, '1'.str_repeat('0', 2 + $percentScale), 0);
            $percent = bcdiv(self::roundRatio($numerator, (string) $costBasis->minor),
                '1'.str_repeat('0', $percentScale), $percentScale);
        }

        return self::FLAGS + [
            'basis' => 'declared_comparable_minor_amounts', 'currency' => $currency, 'currency_scale' => $scale,
            'market_value_minor' => $marketValue === null ? null : (string) $marketValue->minor,
            'cost_basis_minor' => $costBasis === null ? null : (string) $costBasis->minor,
            'unrealized_gain_minor' => $gain, 'return_percent' => $percent, 'percent_scale' => $percentScale,
            'status' => $gain === null ? 'unknown' : 'estimate',
            'return_reason' => $gain === null ? 'missing_input' : ($costBasis->minor === 0 ? 'zero_basis' : null),
            'tax_status' => 'unknown', 'rounding' => 'half_even',
        ];
    }

    /** Annual rate magnitude is an explicit decimal fraction; signed balance sets asset/debt direction. */
    public function simpleInterest(?MinorAmount $balance, ?string $annualRate, string $currency, int $scale): array
    {
        new MinorAmount(0, $currency, $scale);
        if ($balance !== null && ($balance->currency !== $currency || $balance->scale !== $scale)) {
            throw new InvalidArgumentException('Incompatible interest balance.');
        }
        if ($annualRate !== null && ! preg_match('/^(0|[1-9][0-9]{0,29})([.][0-9]{1,18})?$/D', $annualRate)) {
            throw new InvalidArgumentException('Interest requires an exact nonnegative annual decimal rate.');
        }
        $annual = $monthly = null;
        if ($balance !== null && $annualRate !== null) {
            $denominator = '1000000000000000000';
            $rateNumerator = bcmul($annualRate, $denominator, 0);
            $numerator = bcmul((string) $balance->minor, $rateNumerator, 0);
            $annual = self::roundRatio($numerator, $denominator);
            // Do not divide an already rounded annual amount.
            $monthly = self::roundRatio($numerator, bcmul($denominator, '12', 0));
        }

        return self::FLAGS + [
            'basis' => 'simple_constant_balance_and_rate', 'currency' => $currency, 'currency_scale' => $scale,
            'balance_minor' => $balance === null ? null : (string) $balance->minor, 'annual_decimal_rate' => $annualRate,
            'annual_interest_minor' => $annual, 'monthly_interest_minor' => $monthly,
            'status' => $annual === null ? 'unknown' : 'estimate',
            'compounded' => false, 'realized' => false, 'tax_status' => 'unknown', 'rounding' => 'half_even',
        ];
    }

    /** Exact, signed rational rounding; denominator is positive and may exceed machine integer range. */
    private static function roundRatio(string $numerator, string $denominator): string
    {
        $absolute = ltrim($numerator, '-');
        $quotient = bcdiv($absolute, $denominator, 0);
        $remainder = bcmod($absolute, $denominator, 0);
        $comparison = bccomp(bcmul($remainder, '2', 0), $denominator, 0);
        if ($comparison > 0 || ($comparison === 0 && bcmod($quotient, '2', 0) === '1')) {
            $quotient = bcadd($quotient, '1', 0);
        }

        return str_starts_with($numerator, '-') && $quotient !== '0' ? '-'.$quotient : $quotient;
    }
}
