<?php

declare(strict_types=1);

namespace App\Trading\Application\Backtesting;

use App\Trading\Domain\Strategies\DiagnosticStrategyRegistry;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Two-stage, declared chronological holdout with fixed configuration.
 * The caller chooses parameters; no optimization, trusted timestamp or
 * proof that a human has not already inspected the holdout.
 */
final class BacktestHoldoutEvaluator
{
    public const VERSION = 'declared-holdout-v1';
    public const MAX_TOTAL_BARS = 2048;

    /** Only calibration data are accepted at this stage. */
    public function calibrate(array $evidence, array $schedule, DateTimeImmutable $freezeAt,
        string $strategyVersion, array $parameters, int $startingCashCents, int $commissionCents, array $policy): array
    {
        $evaluation = $this->phase($evidence, $schedule, $freezeAt, $strategyVersion, $parameters,
            $startingCashCents, $commissionCents, $policy);
        $receipt = [
            'version' => self::VERSION,
            'freeze_at' => self::stamp($freezeAt),
            'strategy_version' => $strategyVersion,
            'parameters' => $evaluation['run']['strategy_parameters'],
            'starting_cash_cents' => $startingCashCents,
            'commission_cents' => $commissionCents,
            'policy' => ['enabled' => ($policy['enabled'] ?? false) === true,
                'minimum_reserve_cents' => $policy['minimum_reserve_cents'],
                'max_total_exposure_bps' => $policy['max_total_exposure_bps']],
            'period' => self::period($evidence),
            'run_input_digest' => $evaluation['run']['run_input_digest'],
            'evaluation_digest' => $evaluation['evaluation_digest'],
            'full_schedule_digest' => $evaluation['full_schedule_digest'],
            'metrics' => $evaluation['metrics'],
            'qualified' => false,
            'execution_authority' => false,
            'freeze_status' => 'declared_not_timestamp_attested',
        ];
        $receipt['calibration_digest'] = self::digest($receipt);

        return $receipt;
    }

    /**
     * Recompute exact calibration first. The holdout cannot override strategy,
     * parameters, fees, capital or policy; all are bound by the expected digest.
     */
    public function evaluate(array $calibrationEvidence, array $calibrationSchedule, DateTimeImmutable $freezeAt,
        string $strategyVersion, array $parameters, int $startingCashCents, int $commissionCents, array $policy,
        string $expectedCalibrationDigest, array $holdoutEvidence, array $holdoutSchedule,
        DateTimeImmutable $recordedCutoff): array
    {
        if (count($calibrationEvidence) + count($holdoutEvidence) > self::MAX_TOTAL_BARS
            || ! array_is_list($holdoutEvidence) || count($holdoutEvidence) < 2
            || ! preg_match('/^[a-f0-9]{64}$/D', $expectedCalibrationDigest)
            || $freezeAt >= $recordedCutoff) {
            throw new InvalidArgumentException('Invalid holdout boundary or workload.');
        }
        $calibration = $this->calibrate($calibrationEvidence, $calibrationSchedule, $freezeAt,
            $strategyVersion, $parameters, $startingCashCents, $commissionCents, $policy);
        if (! hash_equals($calibration['calibration_digest'], $expectedCalibrationDigest)) {
            throw new InvalidArgumentException('Calibration receipt does not match frozen configuration.');
        }
        // Validate the combined sequence: same instrument/source, increasing
        // civil dates and nonoverlapping sessions, no silent revision selection.
        (new DeclaredBacktestSnapshot())->prefixes(array_merge($calibrationEvidence, $holdoutEvidence), $recordedCutoff);
        if ($holdoutEvidence[0]['open_at'] <= $freezeAt) {
            throw new InvalidArgumentException('Holdout starts before or at declared freeze.');
        }

        // Cold start deliberately excludes calibration bars and positions.
        $evaluation = $this->phase($holdoutEvidence, $holdoutSchedule, $recordedCutoff,
            $calibration['strategy_version'], $calibration['parameters'], $calibration['starting_cash_cents'],
            $calibration['commission_cents'], $calibration['policy']);
        $result = [
            'version' => self::VERSION,
            'calibration' => $calibration,
            'holdout' => [
                'period' => self::period($holdoutEvidence),
                'recorded_cutoff' => self::stamp($recordedCutoff),
                'run_input_digest' => $evaluation['run']['run_input_digest'],
                'evaluation_digest' => $evaluation['evaluation_digest'],
                'full_schedule_digest' => $evaluation['full_schedule_digest'],
                'metrics' => $evaluation['metrics'],
            ],
            'qualified' => false,
            'execution_authority' => false,
            'limitations' => ['declared_freeze_not_trusted_timestamp', 'caller_selected_parameters_not_optimizer',
                'holdout_prior_access_not_proven', 'separate_cold_start_no_positions_or_warmup_carried',
                'different_period_returns_not_directly_comparable', 'declared_source_and_clock_not_authenticated',
                'no_statistical_robustness_claim'],
        ];
        $result['holdout_digest'] = self::digest($result);

        return $result;
    }

    private function phase(array $rows, array $schedule, DateTimeImmutable $cutoff,
        string $version, array $parameters, int $cash, int $fee, array $policy): array
    {
        $strategy = (new DiagnosticStrategyRegistry())->resolve($version, $parameters);
        $count = count($rows);
        if ($count > self::MAX_TOTAL_BARS || $count < $strategy->firstDecisionIndex() + 2
            || count($schedule) !== $count - 1) {
            throw new InvalidArgumentException('Phase lacks an eligible decision or exceeds workload bounds.');
        }
        ksort($schedule, SORT_NUMERIC);
        if (array_keys($schedule) !== range(0, $count - 2)) {
            throw new InvalidArgumentException('Phase requires a complete declared schedule.');
        }
        $validator = new DeclaredBacktestSnapshot();
        $series = $validator->prefixes($rows, $cutoff);
        $planned = [];
        $latestRecorded = null;
        foreach ($schedule as $index => $slot) {
            if (! is_array($slot) || count($slot) !== 2
                || ! ($slot['cutoff'] ?? null) instanceof DateTimeImmutable
                || ! ($slot['valid_until'] ?? null) instanceof DateTimeImmutable) {
                throw new InvalidArgumentException('Invalid holdout decision schedule.');
            }
            $recorded = $rows[$index]['recorded_at'];
            $latestRecorded = $latestRecorded === null || $latestRecorded < $recorded ? $recorded : $latestRecorded;
            if ($latestRecorded > $slot['cutoff']) {
                throw new InvalidArgumentException('Declared prefix recorded after decision cutoff.');
            }
            $planned[$index] = ['signal' => 'HOLD', 'cutoff' => $slot['cutoff'],
                'valid_until' => $slot['valid_until'], 'prefix_digest' => $series['prefixes'][$index]];
        }
        $fullDigest = $validator->inspect($rows, $planned, $cutoff)['digest'];

        $evaluation = (new BacktestPerformanceEvaluator())->run($rows,
            array_filter($schedule, static fn (int $index): bool => $index >= $strategy->firstDecisionIndex(), ARRAY_FILTER_USE_KEY),
            $cutoff, $version, $strategy->parameters(), $cash, $fee, $policy);
        $evaluation['full_schedule_digest'] = $fullDigest;

        return $evaluation;
    }

    private static function period(array $rows): array
    {
        return ['first_date' => $rows[0]['date'], 'last_date' => $rows[count($rows) - 1]['date'], 'bars' => count($rows)];
    }

    private static function stamp(DateTimeImmutable $value): string
    {
        return $value->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.u\Z');
    }

    private static function digest(array $value): string
    {
        return hash('sha256', json_encode($value, JSON_THROW_ON_ERROR));
    }
}
