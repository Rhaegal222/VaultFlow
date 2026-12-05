"use client";

import { useFinance } from "@context/FinanceContext";
import { useAnalytics } from "../../analytics/application/useAnalytics";
import { FinancialGoal, GoalScenario } from "../domain/types";
import {
  projectGoal,
  DEFAULT_HORIZON_MONTHS,
  GoalProjectionResult,
} from "../domain/goalProjection";

/**
 * Reusable "financial goal with scenario comparison" feature.
 *
 * Reuses the app's existing net-worth computation (useAnalytics.currentNetWorth,
 * which sums configuration.assetBalances + fundBalances - debts, the same
 * numbers shown on the Net Worth chart) to suggest a goal's starting balance,
 * instead of requiring the user to re-enter it by hand.
 */
export const useGoals = () => {
  const { configuration, updateConfiguration } = useFinance();
  const { currentNetWorth } = useAnalytics();

  const goals = configuration.financialGoals || [];

  const suggestedStartingBalance = Math.round(currentNetWorth * 100) / 100;

  const getGoalById = (goalId: string): FinancialGoal | undefined =>
    goals.find((g) => g.id === goalId);

  const saveGoal = (goal: FinancialGoal) => {
    const existingIndex = goals.findIndex((g) => g.id === goal.id);
    const now = new Date().toISOString();

    const updatedGoals =
      existingIndex >= 0
        ? goals.map((g) =>
            g.id === goal.id ? { ...goal, updatedAt: now } : g
          )
        : [
            ...goals,
            { ...goal, createdAt: goal.createdAt || now, updatedAt: now },
          ];

    updateConfiguration({ financialGoals: updatedGoals });
  };

  const deleteGoal = (goalId: string) => {
    updateConfiguration({
      financialGoals: goals.filter((g) => g.id !== goalId),
    });
  };

  const saveScenario = (goalId: string, scenario: GoalScenario) => {
    const goal = getGoalById(goalId);
    if (!goal) return;

    const existingIndex = goal.scenarios.findIndex(
      (s) => s.id === scenario.id
    );
    const updatedScenarios =
      existingIndex >= 0
        ? goal.scenarios.map((s) => (s.id === scenario.id ? scenario : s))
        : [...goal.scenarios, scenario];

    saveGoal({ ...goal, scenarios: updatedScenarios });
  };

  const deleteScenario = (goalId: string, scenarioId: string) => {
    const goal = getGoalById(goalId);
    if (!goal) return;

    saveGoal({
      ...goal,
      scenarios: goal.scenarios.filter((s) => s.id !== scenarioId),
    });
  };

  const getProjection = (
    goalId: string,
    horizonMonths: number = DEFAULT_HORIZON_MONTHS
  ): GoalProjectionResult | null => {
    const goal = getGoalById(goalId);
    if (!goal) return null;
    return projectGoal(goal, horizonMonths);
  };

  return {
    goals,
    suggestedStartingBalance,

    getGoalById,
    getProjection,

    saveGoal,
    deleteGoal,
    saveScenario,
    deleteScenario,
  };
};
