<?php

namespace App\Services\FinancialPlanning\Arbitrage;

use DateTimeImmutable;
use InvalidArgumentException;

/** Date-exact cash flows; integer cents, annual effective discount and ACT/365. */
final class DiscountedCashFlow
{
    public function npv(string $valuationDate, array $flows, float $annualRate): float
    {
        $start = $this->date($valuationDate);
        if (!is_finite($annualRate) || $annualRate <= -1) {
            throw new InvalidArgumentException('Annual discount rate must exceed -100%');
        }
        $sum = 0.0;
        foreach ($flows as $flow) {
            $date = $this->date($flow['date'] ?? '');
            $amount = $flow['cents'] ?? null;
            if (!is_int($amount)) {
                throw new InvalidArgumentException('Invalid cash flow cents');
            }
            $days = (int) $start->diff($date)->format('%r%a');
            $sum += $amount / pow(1 + $annualRate, $days / 365);
        }
        return $sum;
    }

    /**
     * Bracket a sign-changing root in (-100%, +infinity), then bisect.
     * Return null if no unique root can be established; never invent an IRR.
     */
    public function xirr(string $valuationDate, array $flows): ?float
    {
        if (count($flows) < 2) {
            return null;
        }
        $hasPositive = false;
        $hasNegative = false;
        foreach ($flows as $flow) {
            $cents = $flow['cents'] ?? null;
            if (!is_int($cents)) {
                throw new InvalidArgumentException('Invalid cash flow cents');
            }
            $hasPositive = $hasPositive || $cents > 0;
            $hasNegative = $hasNegative || $cents < 0;
        }
        if (!$hasPositive || !$hasNegative) {
            return null;
        }
        $low = -0.999;
        $high = 1.0;
        $fLow = $this->npv($valuationDate, $flows, $low);
        $fHigh = $this->npv($valuationDate, $flows, $high);
        while ($fLow * $fHigh > 0 && $high < 1000000) {
            $high = ($high + 1) * 2 - 1;
            $fHigh = $this->npv($valuationDate, $flows, $high);
        }
        if (!is_finite($fLow) || !is_finite($fHigh) || $fLow * $fHigh > 0) {
            return null;
        }
        for ($i = 0; $i < 180; $i++) {
            $mid = ($low + $high) / 2;
            $fMid = $this->npv($valuationDate, $flows, $mid);
            if (abs($fMid) < 0.001 || $high - $low < 1.0e-12) {
                return $mid;
            }
            if (($fMid > 0) === ($fLow > 0)) {
                $low = $mid;
                $fLow = $fMid;
            } else {
                $high = $mid;
            }
        }
        return ($low + $high) / 2;
    }

    private function date(string $date): DateTimeImmutable
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($d === false || $d->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Date must be a valid YYYY-MM-DD date');
        }
        return $d;
    }
}
