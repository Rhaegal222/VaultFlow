<?php

namespace App\Services\FinancialPlanning\Arbitrage;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Compares two externally constructed alternatives with identical underlying
 * project ownership, over the same dates. Flows are net actual cash movements.
 */
final class DatedArbitrageComparator
{
    public function compare(
        string $valuationDate,
        int $openingCashCents,
        int $floorCents,
        array $cashAlternative,
        array $financedAlternative,
        float $discountRate
    ): array {
        if ($openingCashCents < 0 || $floorCents < 0) {
            throw new InvalidArgumentException('Invalid opening liquidity');
        }
        $dcf = new DiscountedCashFlow();
        $cash = $this->aggregate($valuationDate, $cashAlternative);
        $financed = $this->aggregate($valuationDate, $financedAlternative);
        $dates = array_unique(array_merge(array_keys($cash), array_keys($financed)));
        sort($dates, SORT_STRING);
        $cashBalance = $openingCashCents;
        $financedBalance = $openingCashCents;
        $cashMin = $openingCashCents;
        $financedMin = $openingCashCents;
        $cashFirstBreach = $openingCashCents < $floorCents ? $valuationDate : null;
        $financedFirstBreach = $cashFirstBreach;
        $deltaFlows = [];
        $timeline = [];
        foreach ($dates as $date) {
            $a = $cash[$date] ?? 0;
            $b = $financed[$date] ?? 0;
            $cashBalance += $a;
            $financedBalance += $b;
            $cashMin = min($cashMin, $cashBalance);
            $financedMin = min($financedMin, $financedBalance);
            if ($cashFirstBreach === null && $cashBalance < $floorCents) $cashFirstBreach = $date;
            if ($financedFirstBreach === null && $financedBalance < $floorCents) $financedFirstBreach = $date;
            $deltaFlows[] = ['date' => $date, 'cents' => $b - $a];
            $timeline[] = [
                'date' => $date,
                'cash_liquidity_cents' => $cashBalance,
                'financed_liquidity_cents' => $financedBalance,
                'incremental_flow_cents' => $b - $a,
            ];
        }
        return [
            'incremental_npv_cents' => (int) round($dcf->npv($valuationDate, $deltaFlows, $discountRate)),
            'ending_liquidity_difference_cents' => $financedBalance - $cashBalance,
            'cash_minimum_liquidity_cents' => $cashMin,
            'financed_minimum_liquidity_cents' => $financedMin,
            'cash_first_breach_date' => $cashFirstBreach,
            'financed_first_breach_date' => $financedFirstBreach,
            'financed_satisfies_reserve' => $financedFirstBreach === null,
            'timeline' => $timeline,
            'warnings' => ['project_value_and_outstanding_debt_must_be_valued_separately', 'model_input_validation_required'],
        ];
    }

    private function aggregate(string $valuationDate, array $flows): array
    {
        $start = DateTimeImmutable::createFromFormat('!Y-m-d', $valuationDate);
        if (!$start || $start->format('Y-m-d') !== $valuationDate) {
            throw new InvalidArgumentException('Invalid valuation date');
        }
        $grouped = [];
        foreach ($flows as $flow) {
            $date = $flow['date'] ?? '';
            $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            $amount = $flow['cents'] ?? null;
            if (!$d || $d->format('Y-m-d') !== $date || $d < $start || !is_int($amount)) {
                throw new InvalidArgumentException('Malformed or historic cash flow');
            }
            $grouped[$date] = ($grouped[$date] ?? 0) + $amount;
        }
        return $grouped;
    }
}
