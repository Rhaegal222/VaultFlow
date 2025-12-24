/**
 * Strategy Application Logic
 * Clean Architecture: Application Layer - Hooks & State
 *
 * Bridges domain logic with UI/React state.
 */

import { useFinance } from "@context/FinanceContext";
import { useMemo } from "react";
import {
  getMonthlyStrategyTasks,
  calculateMonthlyProgress,
  calculateAmountFromSource,
} from "../domain/logic";
import { evaluateAllStepAlerts } from "../domain/alertLogic";
import { Strategy, StrategyStep } from "../domain/types";
import { StepAlertResult } from "../domain/alertTypes";

export const useStrategy = () => {
  // 1. ACCESS GLOBAL STORE
  const {
    financials,
    configuration,
    viewMonth,
    activeYear,
    toggleTask: contextToggleTask,
    updateConfiguration,
    globalBalances,
  } = useFinance();

  // 2. SELECT (Slice)
  const strategies = configuration.strategies || [];
  const activeStrategyId = configuration.activeStrategyId || "inverse_atm";
  const activeStrategy = strategies.find((s) => s.id === activeStrategyId);

  // 3. COMPUTE (Domain Logic)
  // Use domain logic to transform state into view-ready data
  const tasks = getMonthlyStrategyTasks(financials, configuration, viewMonth);
  const progress = calculateMonthlyProgress(
    financials,
    configuration,
    viewMonth
  );

  const getStepAmount = (step: StrategyStep) => {
    return calculateAmountFromSource(
      step.flow.amountSource,
      configuration,
      step.flow.customAmount
    );
  };

  // 4. EVALUATE STEP ALERTS
  const activeAlerts: StepAlertResult[] = useMemo(() => {
    if (!activeStrategy) return [];
    return evaluateAllStepAlerts(
      activeStrategy.steps,
      configuration,
      globalBalances,
      viewMonth
    );
  }, [activeStrategy, configuration, globalBalances, viewMonth]);

  const isStepCompleted = (stepId: string): boolean => {
    const taskKey = `${viewMonth}_${stepId}`;
    return !!financials.monthlyTasks?.[taskKey];
  };

  const getTaskKey = (stepId: string) => `${viewMonth}_${stepId}`;

  const canExecuteStep = (
    order: number,
    checkProgress: (id: string) => boolean
  ) => {
    if (order === 1) return true;
    // Find previous step
    if (!activeStrategy) return false;
    const prevStep = activeStrategy.steps.find((s) => s.order === order - 1);
    if (!prevStep) return true;

    // Check if previous step is completed
    return checkProgress(prevStep.id);
  };

  // 4. ACTIONS
  const executeStep = (
    strategyId: string, // Unused but kept for API consistency if needed
    stepId: string,
    checkCallback?: (id: string) => boolean
  ) => {
    const taskKey = getTaskKey(stepId);
    contextToggleTask(taskKey);
  };

  const undoStep = (strategyId: string, stepId: string) => {
    const taskKey = getTaskKey(stepId);
    // ToggleTask handles both check and uncheck
    contextToggleTask(taskKey);
  };

  const saveStrategy = (updatedStrategy: Strategy) => {
    const newStrategies = strategies.map((s) =>
      s.id === updatedStrategy.id ? updatedStrategy : s
    );
    // If new
    if (!strategies.find((s) => s.id === updatedStrategy.id)) {
      newStrategies.push(updatedStrategy);
    }

    updateConfiguration({
      strategies: newStrategies,
      activeStrategyId: updatedStrategy.id,
    });
  };

  const setActiveStrategy = (strategyId: string) => {
    updateConfiguration({ activeStrategyId: strategyId });
  };

  const deleteStrategy = (strategyId: string) => {
    const newStrategies = strategies.filter((s) => s.id !== strategyId);
    const newActiveId =
      activeStrategyId === strategyId
        ? newStrategies.length > 0
          ? newStrategies[0].id
          : ""
        : activeStrategyId;

    updateConfiguration({
      strategies: newStrategies,
      activeStrategyId: newActiveId,
    });
  };

  return {
    // State / Selectors
    tasks,
    progress,
    viewMonth,
    activeYear,
    activeStrategy,
    strategies,
    activeAlerts, // NEW: Active alerts based on conditions

    // Computeds
    getStepAmount,
    isStepCompleted, // exposed for UI specific checks
    canExecuteStep,

    // Actions
    toggleTask: (taskId: string) =>
      executeStep("", taskId.split("_")[1] || taskId), // Adapter if UI passes full ID or partial
    executeStep,
    undoStep,
    saveStrategy,
    setActiveStrategy,
    deleteStrategy,
  };
};
