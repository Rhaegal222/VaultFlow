<?php

declare(strict_types=1);

namespace App\Services\Payslips;

use App\Contracts\Payslip\PayslipInterface;
use App\Models\Payslip;
use App\Models\User;

/**
 * Flags anomalies across a user's payslip history:
 *
 *  (a) "netto sospettosamente piatto" — net pay identical (within a few
 *      euros) across 3+ consecutive months despite gross pay varying.
 *  (b) a month whose net pay deviates from the trailing-6-month average
 *      net by more than a configurable percentage (default 15%).
 *  (c) a month whose net pay falls short of the user's configured
 *      "target net" (e.g. a verbally-agreed salary) by more than a
 *      configurable percentage (default 5%).
 *
 * Returns plain structured anomaly arrays (type, month, description,
 * severity, ...), not booleans, so the frontend can render a real list.
 */
class PayslipAnomalyService
{
    /** Net amounts within this many euros of each other count as "flat". */
    protected float $flatNetToleranceEuro = 3.0;

    /** Gross must vary by at least this much across a flat-net run to be suspicious. */
    protected float $grossVarianceMinEuro = 5.0;

    protected float $defaultDeviationThresholdPercent = 15.0;

    protected float $defaultShortfallThresholdPercent = 5.0;

    public function __construct(
        protected PayslipInterface $repository
    ) {}

    /**
     * @return array<int, array{type: string, month: string, severity: string, description: string, payslip_ids: array}>
     */
    public function detect(User $user): array
    {
        $payslips = $this->repository->getAllForUser($user); // ascending by month
        $settings = $this->repository->getSettingsForUser($user);

        $anomalies = [];
        $anomalies = array_merge($anomalies, $this->detectFlatNet($payslips));
        $anomalies = array_merge($anomalies, $this->detectDeviationFromAverage($payslips, $settings));

        if ($settings && $settings->target_net_amount) {
            $anomalies = array_merge($anomalies, $this->detectTargetShortfall($payslips, $settings));
        }

        usort($anomalies, fn ($a, $b) => strcmp($b['month'], $a['month']));

        return $anomalies;
    }

    /**
     * Rule (a): scan for runs of 3+ consecutive months where net pay barely
     * moves while gross pay does — a sign of an unexplained deduction eating
     * any raise/variation.
     */
    protected function detectFlatNet(\Illuminate\Support\Collection $payslips): array
    {
        $anomalies = [];
        $run = [];

        foreach ($payslips as $payslip) {
            if (empty($run)) {
                $run[] = $payslip;
                continue;
            }

            $prev = end($run);
            $netDiff = abs((float) $payslip->net_amount - (float) $prev->net_amount);

            if ($this->isConsecutiveMonth($prev, $payslip) && $netDiff <= $this->flatNetToleranceEuro) {
                $run[] = $payslip;
            } else {
                $anomalies = array_merge($anomalies, $this->flushFlatRun($run));
                $run = [$payslip];
            }
        }
        $anomalies = array_merge($anomalies, $this->flushFlatRun($run));

        return $anomalies;
    }

    protected function isConsecutiveMonth(Payslip $a, Payslip $b): bool
    {
        return $a->month->copy()->addMonthNoOverflow()->isSameMonth($b->month);
    }

    /**
     * @param  array<int, Payslip>  $run
     */
    protected function flushFlatRun(array $run): array
    {
        if (count($run) < 3) {
            return [];
        }

        $grossValues = array_map(fn (Payslip $p) => (float) $p->gross_amount, $run);
        $grossVariance = max($grossValues) - min($grossValues);

        if ($grossVariance < $this->grossVarianceMinEuro) {
            // Gross barely moved either — flat net is expected, not suspicious.
            return [];
        }

        $months = array_map(fn (Payslip $p) => $p->month->format('Y-m'), $run);
        $lastPayslip = end($run);
        $avgNet = array_sum(array_map(fn (Payslip $p) => (float) $p->net_amount, $run)) / count($run);

        return [[
            'type' => 'flat_net',
            'month' => $lastPayslip->month->toDateString(),
            'month_range' => [$months[0], end($months)],
            'severity' => count($run) >= 4 ? 'high' : 'medium',
            'description' => sprintf(
                'Il netto è rimasto praticamente invariato (~€%.2f) per %d mesi consecutivi (%s) nonostante il lordo sia variato di €%.2f. Verifica se ci sono trattenute non giustificate.',
                $avgNet,
                count($run),
                implode(', ', $months),
                $grossVariance
            ),
            'payslip_ids' => array_map(fn (Payslip $p) => $p->id, $run),
        ]];
    }

    /**
     * Rule (b): month deviates from its own trailing-6-month average net by
     * more than the configured threshold (default 15%).
     */
    protected function detectDeviationFromAverage(\Illuminate\Support\Collection $payslips, ?\App\Models\PayslipSetting $settings): array
    {
        $threshold = $settings?->deviation_threshold_percent
            ? (float) $settings->deviation_threshold_percent
            : $this->defaultDeviationThresholdPercent;

        $anomalies = [];
        $list = $payslips->values()->all();

        foreach ($list as $index => $payslip) {
            $windowStart = max(0, $index - 6);
            $window = array_slice($list, $windowStart, $index - $windowStart);

            if (count($window) < 3) {
                continue; // Not enough history to trust an average yet.
            }

            $avg = array_sum(array_map(fn (Payslip $p) => (float) $p->net_amount, $window)) / count($window);

            if ($avg <= 0) {
                continue;
            }

            $deviationPercent = (((float) $payslip->net_amount - $avg) / $avg) * 100;

            if (abs($deviationPercent) > $threshold) {
                $anomalies[] = [
                    'type' => 'net_deviation',
                    'month' => $payslip->month->toDateString(),
                    'severity' => abs($deviationPercent) > $threshold * 2 ? 'high' : 'medium',
                    'description' => sprintf(
                        'Il netto di %s (€%.2f) si discosta del %.1f%% dalla media degli ultimi %d mesi (€%.2f).',
                        $payslip->month->translatedFormat('F Y'),
                        (float) $payslip->net_amount,
                        $deviationPercent,
                        count($window),
                        $avg
                    ),
                    'payslip_ids' => [$payslip->id],
                ];
            }
        }

        return $anomalies;
    }

    /**
     * Rule (c): month falls short of the user-configured target net by more
     * than the configured shortfall threshold (default 5%).
     */
    protected function detectTargetShortfall(\Illuminate\Support\Collection $payslips, \App\Models\PayslipSetting $settings): array
    {
        $threshold = (float) $settings->shortfall_threshold_percent ?: $this->defaultShortfallThresholdPercent;
        $target = (float) $settings->target_net_amount;

        if ($target <= 0) {
            return [];
        }

        $anomalies = [];

        foreach ($payslips as $payslip) {
            $shortfallPercent = (($target - (float) $payslip->net_amount) / $target) * 100;

            if ($shortfallPercent > $threshold) {
                $anomalies[] = [
                    'type' => 'target_shortfall',
                    'month' => $payslip->month->toDateString(),
                    'severity' => $shortfallPercent > 20 ? 'high' : ($shortfallPercent > 10 ? 'medium' : 'low'),
                    'description' => sprintf(
                        'Il netto di %s (€%.2f) è inferiore del %.1f%% rispetto al target concordato di €%.2f.',
                        $payslip->month->translatedFormat('F Y'),
                        (float) $payslip->net_amount,
                        $shortfallPercent,
                        $target
                    ),
                    'payslip_ids' => [$payslip->id],
                ];
            }
        }

        return $anomalies;
    }
}
