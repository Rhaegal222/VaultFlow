<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\FinancialGoal;
use App\Models\GoalScenario;
use App\Services\FinancialPlanning\MarketData\ExactJsonNumber;
use App\Services\FinancialPlanning\MarketData\ExactProviderJsonDecoder;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** Legacy nominal cash-flow projection; no rate, posting or qualification authority. */
readonly class GoalProjectionService
{
    public const DEFAULT_HORIZON_MONTHS = 12;
    // Defensive technical ceilings, not an approved business planning horizon.
    public const MAX_HORIZON_MONTHS = 600;
    public const MAX_SCENARIOS = 16;
    public const MAX_ONE_TIME_COSTS = 128;
    public const MAX_FLOW_BYTES = 65536;

    public static function parseHorizon(mixed $value): int
    {
        if ((! is_int($value) && (! is_string($value) || ! preg_match('/^[1-9][0-9]{0,2}$/D', $value)))
            || (int) $value < 1 || (int) $value > self::MAX_HORIZON_MONTHS) {
            self::invalid('months', 'Projection horizon must be an integer within the supported bounds.');
        }

        return (int) $value;
    }

    public static function parseDirection(mixed $value): string
    {
        if (! in_array($value, ['at_least', 'at_most'], true)) {
            self::invalid('target_direction', 'An explicit supported target direction is required.');
        }

        return $value;
    }

    public function projectGoal(FinancialGoal $goal, int $horizonMonths = self::DEFAULT_HORIZON_MONTHS, ?string $direction = null): array
    {
        self::parseHorizon($horizonMonths);
        if ($direction !== null) {
            self::parseDirection($direction);
        }
        // Do not eager-load an unbounded scenario relation or arbitrary JSON payload.
        // Preloaded callers still get the same cardinality and per-scenario guards.
        $scenarios = $goal->relationLoaded('scenarios') ? $goal->scenarios : $goal->scenarios()
            ->select(['id', 'financial_goal_id', 'name', 'monthly_income', 'monthly_fixed_expenses'])
            ->selectRaw('CASE WHEN octet_length(one_time_costs::text) <= ? THEN one_time_costs::text ELSE NULL END AS one_time_costs', [self::MAX_FLOW_BYTES])
            ->selectRaw('CASE WHEN octet_length(one_time_costs::text) > ? THEN 1 ELSE 0 END AS projection_payload_oversize', [self::MAX_FLOW_BYTES])
            ->orderBy('id')->limit(self::MAX_SCENARIOS + 1)->get();
        if ($scenarios->count() > self::MAX_SCENARIOS) {
            self::invalid('scenarios', 'Projection scenario count exceeds the supported bound.');
        }
        $target = self::minor($goal->getAttributes()['target_amount'] ?? null);
        $starting = self::minor($goal->getAttributes()['starting_balance'] ?? null);
        $projected = [];
        foreach ($scenarios as $scenario) {
            $projected[] = $this->projectScenario($goal, $scenario, $horizonMonths, $direction);
        }

        return [
            'goal' => [
                'id' => $goal->id, 'name' => $goal->name,
                'target_amount' => self::display($target), 'target_amount_minor' => $target,
                'starting_balance' => self::display($starting), 'starting_balance_minor' => $starting,
                'target_date' => $goal->target_date ? $goal->target_date->toDateString() : null,
                'horizon_months' => $horizonMonths, 'target_direction' => $direction,
                'amount_scale' => 2, 'basis' => 'nominal_declared_flows',
            ],
            'scenarios' => $projected,
        ];
    }

    public function projectScenario(FinancialGoal $goal, GoalScenario $scenario, int $horizonMonths, ?string $direction = null): array
    {
        self::parseHorizon($horizonMonths);
        if ($direction !== null) {
            self::parseDirection($direction);
        }
        if ($goal->id === null || $scenario->financial_goal_id !== $goal->id) {
            self::invalid('scenarios', 'Scenario does not belong to the supplied goal.');
        }
        $startingBalance = self::minor($goal->getAttributes()['starting_balance'] ?? null);
        $targetAmount = self::minor($goal->getAttributes()['target_amount'] ?? null);
        $income = self::minor($scenario->getAttributes()['monthly_income'] ?? null);
        $expenses = self::minor($scenario->getAttributes()['monthly_fixed_expenses'] ?? null);
        $netMonthly = bcsub($income, $expenses, 0);
        $costsByMonth = $this->groupOneTimeCostsByMonth($scenario);
        $months = [];
        $balance = $startingBalance;
        $crossingMonth = null;
        for ($month = 0; $month <= $horizonMonths; $month++) {
            if ($month !== 0) {
                $balance = bcadd($balance, $netMonthly, 0);
            }
            $costs = $costsByMonth[$month] ?? [];
            foreach ($costs as $cost) {
                $balance = bcadd($balance, $cost['amount_minor'], 0);
            }
            // First attainment after all signed flows for this month, including month zero.
            $comparison = bccomp($balance, $targetAmount, 0);
            if ($crossingMonth === null && (($direction === 'at_least' && $comparison >= 0)
                || ($direction === 'at_most' && $comparison <= 0))) {
                $crossingMonth = $month;
            }
            $months[] = ['month' => $month, 'balance' => self::display($balance),
                'balance_minor' => $balance, 'one_time_costs' => $costs];
        }

        return [
            'scenario_id' => $scenario->id, 'scenario_name' => $scenario->name,
            'monthly_income' => self::display($income), 'monthly_income_minor' => $income,
            'monthly_fixed_expenses' => self::display($expenses), 'monthly_fixed_expenses_minor' => $expenses,
            'net_monthly' => self::display($netMonthly), 'net_monthly_minor' => $netMonthly,
            'months' => $months, 'target_direction' => $direction, 'target_crossing_month' => $crossingMonth,
            // Missing direction is unknown, not false and not an inferred target.
            'reaches_target' => $direction === null ? null : $crossingMonth !== null,
            'target_status' => $direction === null ? 'direction_required' : ($crossingMonth === null ? 'not_reached' : 'reached'),
        ];
    }

    /** Validate the same Eloquent JSON representation before a scenario write. */
    public static function validateFlowsForPersistence(?array $flows): void
    {
        if ($flows !== null && (! array_is_list($flows) || count($flows) > self::MAX_ONE_TIME_COSTS)) {
            self::invalid('one_time_costs', 'A bounded list of signed flows is required.');
        }

        $scenario = new GoalScenario(['one_time_costs' => $flows]);
        (new self())->groupOneTimeCostsByMonth($scenario);
    }

    private function groupOneTimeCostsByMonth(GoalScenario $scenario): array
    {
        $attributes = $scenario->getAttributes();
        if ((int) ($attributes['projection_payload_oversize'] ?? 0) !== 0) {
            self::invalid('one_time_costs', 'Projection flow payload exceeds the supported bound.');
        }
        $raw = $attributes['one_time_costs'] ?? null;
        if ($raw === null) {
            return [];
        }
        if (! is_string($raw) || strlen($raw) > self::MAX_FLOW_BYTES || ! str_starts_with(ltrim($raw), '[')) {
            self::invalid('one_time_costs', 'A bounded list of signed flows is required.');
        }
        try {
            // Reuse the exact JSON lexeme decoder, avoiding PHP float conversion of persisted flows.
            $flows = ExactProviderJsonDecoder::decode($raw);
        } catch (InvalidArgumentException) {
            self::invalid('one_time_costs', 'Invalid projection flow payload.');
        }
        if (! array_is_list($flows) || count($flows) > self::MAX_ONE_TIME_COSTS) {
            self::invalid('one_time_costs', 'Projection flow count exceeds the supported bound.');
        }
        $grouped = [];
        foreach ($flows as $cost) {
            if (! is_array($cost) || array_diff(array_keys($cost), ['month_offset','amount','label']) !== []
                || ! array_key_exists('month_offset', $cost) || ! array_key_exists('amount', $cost)) {
                self::invalid('one_time_costs', 'A consistent signed flow is required.');
            }
            $offset = $cost['month_offset'];
            if ($offset instanceof ExactJsonNumber) {
                $offset = $offset->lexeme;
            }
            if (! is_string($offset) || ! preg_match('/^(0|[1-9][0-9]{0,2})$/D', $offset)
                || (int) $offset > self::MAX_HORIZON_MONTHS) {
                self::invalid('one_time_costs', 'Flow offset exceeds the supported bounds.');
            }
            $label = $cost['label'] ?? null;
            if ($label !== null && (! is_string($label) || strlen($label) > 1020)) {
                self::invalid('one_time_costs', 'Invalid flow label.');
            }
            $minor = self::minor($cost['amount']);
            $grouped[(int) $offset][] = ['amount' => self::display($minor), 'amount_minor' => $minor, 'label' => $label];
        }

        return $grouped;
    }

    /** Exact scale two over stored decimal/JSON lexemes; reject excess precision instead of rounding. */
    private static function minor(mixed $value): string
    {
        if ($value instanceof ExactJsonNumber) {
            $value = $value->lexeme;
        } elseif (is_int($value)) {
            $value = (string) $value;
        } elseif (is_float($value) && is_finite($value)) {
            // Legacy model DTO inputs may already have lost precision; no source-attestation claim.
            $value = json_encode($value, JSON_PRESERVE_ZERO_FRACTION);
        }
        if (! is_string($value) || ! preg_match('/^-?(?:0|[1-9][0-9]{0,12})(?:[.][0-9]{1,2}0*)?$/D', $value)
            || strlen($value) > 40) {
            self::invalid('amount', 'Projection amounts require bounded exact cent-scale decimals.');
        }

        return bcmul($value, '100', 0);
    }

    /** Legacy numeric presentation only; authoritative arithmetic is the minor-unit string. */
    private static function display(string $minor): float
    {
        return (float) bcdiv($minor, '100', 2);
    }

    private static function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
