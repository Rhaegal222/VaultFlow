/**
 * Strategy Domain Logic
 * Clean Architecture: Domain Layer - Business Logic
 *
 * Contains pure functions for the Bancomat Inverso strategy engine.
 * No UI dependencies.
 */

import {
  AppConfiguration,
  FinancialState,
  YearlyData,
} from "../../../shared/types";
import {
  normalizeToMonthly,
  calculateTotalSinkingFunds,
  calculateTotalSubscriptions,
  calculateTotalVehicles,
} from "../../../shared/utils";
import { StrategyTask } from "./types";

/**
 * Calculates the amount for a specific source configuration
 */
export const calculateAmountFromSource = (
  source: string,
  config: AppConfiguration,
  customAmount?: number
): number => {
  // 1. Income
  const standardIncome = config.incomeSources
    .filter((i) => i.isStandard)
    .reduce((s, i) => s + i.expectedAmount, 0);

  // 2. Funds
  const totalFunds = calculateTotalSinkingFunds(config);

  // 3. Lifestyle
  const variableCosts = (
    config.profile.lifestyle.budgetCategories || []
  ).reduce(
    (acc, cat) => acc + normalizeToMonthly(cat.amount, cat.frequency),
    0
  );

  const totalSubs = calculateTotalSubscriptions(config);
  const totalVehicles = calculateTotalVehicles(config);
  const totalLifestyle = variableCosts + totalSubs + totalVehicles;

  switch (source) {
    case "TOTAL_INCOME":
      return standardIncome;
    case "SINKING_FUNDS":
      return totalFunds;
    case "LIFESTYLE":
      return totalLifestyle;
    case "SURPLUS":
      return Math.max(0, standardIncome - totalFunds - totalLifestyle);
    case "CUSTOM":
      return customAmount || 0;
    case "INCOME_SOURCE":
      return customAmount || 0;
    default:
      return 0;
  }
};

/**
 * Generates the list of tasks for a specific month based on the active strategy
 */
export const getMonthlyStrategyTasks = (
  state: FinancialState,
  config: AppConfiguration,
  monthIndex: number = new Date().getMonth()
): StrategyTask[] => {
  const tasks: StrategyTask[] = [];
  const completedMap = state.monthlyTasks || {};

  // Prefix keys with month index (e.g., "0_STEP_1")
  const getKey = (stepId: string) => `${monthIndex}_${stepId}`;

  // Get Active Strategy
  const activeStrategyId = config.activeStrategyId || "inverse_atm";
  const strategies = config.strategies || [];
  const activeStrategy = strategies.find((s) => s.id === activeStrategyId);

  // Default Fallback if no strategy found
  if (!activeStrategy) return tasks;

  // Helper for Amount Calculation - encapsulated within the domain logic
  const calculateStepAmount = (
    source: string,
    customAmount?: number
  ): number => {
    return calculateAmountFromSource(source, config, customAmount);
  };

  // Generate Tasks from Strategy Steps
  activeStrategy.steps.forEach((step) => {
    const targetAmount = calculateStepAmount(
      step.flow.amountSource,
      step.flow.customAmount
    );

    tasks.push({
      id: getKey(step.id),
      step: step.order,
      label: step.label,
      targetAmount: targetAmount,
      actionType: step.type === "TRANSFER" ? "TRANSFER" : "CHECK",
      isCompleted: !!completedMap[getKey(step.id)],
    });
  });

  // Sort by order
  return tasks.sort((a, b) => a.step - b.step);
};

/**
 * Calculates percentage completion for a specific month
 */
export const calculateMonthlyProgress = (
  state: FinancialState,
  config: AppConfiguration,
  monthIndex: number
): number => {
  const tasks = getMonthlyStrategyTasks(state, config, monthIndex);
  if (tasks.length === 0) return 0;

  const completed = tasks.filter((t) => t.isCompleted).length;
  return Math.round((completed / tasks.length) * 100);
};

/**
 * Calculates annual progress based on fully completed months
 * Uses YearlyData to scan across all months
 */
export const calculateAnnualProgress = (
  yearData: YearlyData,
  config: AppConfiguration
): number => {
  if (!yearData?.months) return 0;

  const activeStrategyId = config.activeStrategyId || "inverse_atm";
  const strategies = config.strategies || [];
  const activeStrategy = strategies.find((s) => s.id === activeStrategyId);
  if (!activeStrategy || activeStrategy.steps.length === 0) return 0;

  let completedMonths = 0;
  for (let m = 0; m < 12; m++) {
    const monthData = yearData.months[m];
    if (!monthData) continue;

    // We check monthData.strategyProgress directly if available,
    // but to be safe and consistent with older data, we could re-evaluate tasks.
    // However, the new architecture prefers using stored state.
    // The previous fix used strategyProgress check:
    const progress = monthData.strategyProgress || [];
    const completedSteps = progress.filter((sp) => sp.isCompleted).length;

    // A month is "complete" if all strategy steps are done
    if (completedSteps >= activeStrategy.steps.length) {
      completedMonths++;
    }
  }
  return Math.round((completedMonths / 12) * 100);
};
