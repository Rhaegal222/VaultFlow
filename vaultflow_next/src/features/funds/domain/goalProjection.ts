import { FinancialGoal, GoalScenario, OneTimeCost } from "./types";

/**
 * Client-side mirror of vaultflow_backend's App\Services\GoalProjectionService.
 * Keep the two in sync: this lets the goal comparison render instantly from
 * local state (like the rest of the `funds` feature) while the backend
 * exposes the same algorithm over the API for future server-driven use.
 */
export const DEFAULT_HORIZON_MONTHS = 12;

export interface ScenarioMonthProjection {
  month: number;
  balance: number;
  oneTimeCosts: { amount: number; label?: string }[];
}

export interface ScenarioProjectionResult {
  scenarioId: string;
  scenarioName: string;
  monthlyIncome: number;
  monthlyFixedExpenses: number;
  netMonthly: number;
  months: ScenarioMonthProjection[];
  /** First month (0-based) the balance reaches/crosses the target, or null if never within the horizon. */
  targetCrossingMonth: number | null;
  reachesTarget: boolean;
}

export interface GoalProjectionResult {
  startingBalance: number;
  targetAmount: number;
  horizonMonths: number;
  scenarios: ScenarioProjectionResult[];
}

const round2 = (n: number): number => Math.round(n * 100) / 100;

function groupCostsByMonth(
  costs: OneTimeCost[] | undefined
): Record<number, { amount: number; label?: string }[]> {
  const grouped: Record<number, { amount: number; label?: string }[]> = {};
  for (const cost of costs || []) {
    const offset = cost.monthOffset ?? 0;
    if (!grouped[offset]) grouped[offset] = [];
    grouped[offset].push({ amount: cost.amount, label: cost.label });
  }
  return grouped;
}

function sumCosts(costs?: { amount: number }[]): number {
  return (costs || []).reduce((sum, c) => sum + c.amount, 0);
}

/**
 * A scenario "crosses" the target the first month its balance reaches or
 * passes the target from whichever side the starting balance began on. This
 * covers both "refill above a threshold" goals (starting below, climbing up)
 * and "stay under a cap" goals (starting above, coming down), and treats a
 * goal that starts exactly at the target as already reached.
 */
function hasCrossedTarget(
  startingBalance: number,
  targetAmount: number,
  balance: number
): boolean {
  if (startingBalance < targetAmount) return balance >= targetAmount;
  if (startingBalance > targetAmount) return balance <= targetAmount;
  return true;
}

/**
 * Month-by-month balance for a single scenario. Month 0 is the starting
 * snapshot (starting balance plus any one-time cost at offset 0, e.g. a
 * down payment paid immediately). From month 1 onward, each month accrues
 * (monthlyIncome - monthlyFixedExpenses) and then applies any one-time
 * costs scheduled for that offset.
 */
export function projectScenario(
  goal: FinancialGoal,
  scenario: GoalScenario,
  horizonMonths: number = DEFAULT_HORIZON_MONTHS
): ScenarioProjectionResult {
  const startingBalance = goal.startingBalance;
  const targetAmount = goal.targetAmount;
  const netMonthly = round2(
    scenario.monthlyIncome - scenario.monthlyFixedExpenses
  );
  const costsByMonth = groupCostsByMonth(scenario.oneTimeCosts);

  let balance = startingBalance;
  let crossingMonth: number | null = null;
  const months: ScenarioMonthProjection[] = [];

  for (let month = 0; month <= horizonMonths; month++) {
    if (month === 0) {
      balance += sumCosts(costsByMonth[0]);
    } else {
      balance += netMonthly;
      balance += sumCosts(costsByMonth[month]);
    }
    balance = round2(balance);

    months.push({
      month,
      balance,
      oneTimeCosts: costsByMonth[month] || [],
    });

    if (
      crossingMonth === null &&
      hasCrossedTarget(startingBalance, targetAmount, balance)
    ) {
      crossingMonth = month;
    }
  }

  return {
    scenarioId: scenario.id,
    scenarioName: scenario.name,
    monthlyIncome: scenario.monthlyIncome,
    monthlyFixedExpenses: scenario.monthlyFixedExpenses,
    netMonthly,
    months,
    targetCrossingMonth: crossingMonth,
    reachesTarget: crossingMonth !== null,
  };
}

/** Project every scenario attached to a goal over the given horizon. */
export function projectGoal(
  goal: FinancialGoal,
  horizonMonths: number = DEFAULT_HORIZON_MONTHS
): GoalProjectionResult {
  return {
    startingBalance: goal.startingBalance,
    targetAmount: goal.targetAmount,
    horizonMonths,
    scenarios: goal.scenarios.map((scenario) =>
      projectScenario(goal, scenario, horizonMonths)
    ),
  };
}
