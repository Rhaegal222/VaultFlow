"use client";

import { useFinance } from "@context/FinanceContext";
import { useAssets } from "../../assets/application/useAssets";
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

  // 2. ACCESS FEATURE HOOKS (for delegation)
  const { transfer, deposit, withdraw } = useAssets();

  // 3. SELECT (Slice)
  const strategies = configuration.strategies || [];
  const activeStrategyId = configuration.activeStrategyId || "inverse_atm";
  const activeStrategy = strategies.find((s) => s.id === activeStrategyId);

  // 4. COMPUTE (Domain Logic)
  const tasks = getMonthlyStrategyTasks(financials, configuration, viewMonth);
  const progress = calculateMonthlyProgress(
    financials,
    configuration,
    viewMonth
  );

  const getStepAmount = (step: StrategyStep) => {
    // If linked to an income source, get the amount from that source
    if (
      step.flow.amountSource === "INCOME_SOURCE" &&
      step.flow.incomeSourceId
    ) {
      const incomeSource = configuration.incomeSources.find(
        (s) => s.id === step.flow.incomeSourceId
      );
      if (incomeSource) {
        return incomeSource.expectedAmount;
      }
    }
    return calculateAmountFromSource(
      step.flow.amountSource,
      configuration,
      step.flow.customAmount
    );
  };

  // 5. EVALUATE STEP ALERTS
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
    if (!activeStrategy) return false;
    const prevStep = activeStrategy.steps.find((s) => s.order === order - 1);
    if (!prevStep) return true;
    return checkProgress(prevStep.id);
  };

  /**
   * Execute the financial transaction for a step
   * DELEGATES to useAssets for proper module separation
   *
   * Handles:
   * - TRANSFER: moves money between accounts
   * - INCOME: deposits income to the linked asset
   */
  const executeStepTransaction = (step: StrategyStep) => {
    // Only process steps that involve money movement
    if (step.type !== "TRANSFER" && step.type !== "INCOME") return;

    const amount = getStepAmount(step);
    if (amount <= 0) return;

    const { fromAccountId, toAccountId, incomeSourceId } = step.flow;

    if (step.type === "INCOME") {
      // For INCOME type: find the deposit asset from the linked income source
      if (incomeSourceId) {
        const incomeSource = configuration.incomeSources.find(
          (s) => s.id === incomeSourceId
        );
        if (incomeSource?.depositAssetId) {
          deposit(incomeSource.depositAssetId, amount, step.label);
        }
      } else if (toAccountId) {
        // Fallback: use toAccountId if specified
        deposit(toAccountId, amount, step.label);
      }
    } else if (step.type === "TRANSFER") {
      if (fromAccountId && toAccountId) {
        transfer(fromAccountId, toAccountId, amount, step.label);
      } else if (toAccountId) {
        deposit(toAccountId, amount, step.label);
      }
    }
  };

  /**
   * Revert the financial transaction for a step
   * DELEGATES to useAssets for proper module separation
   */
  const revertStepTransaction = (step: StrategyStep) => {
    if (step.type !== "TRANSFER" && step.type !== "INCOME") return;

    const amount = getStepAmount(step);
    if (amount <= 0) return;

    const { fromAccountId, toAccountId, incomeSourceId } = step.flow;

    if (step.type === "INCOME") {
      // For INCOME type: withdraw from the deposit asset
      if (incomeSourceId) {
        const incomeSource = configuration.incomeSources.find(
          (s) => s.id === incomeSourceId
        );
        if (incomeSource?.depositAssetId) {
          withdraw(
            incomeSource.depositAssetId,
            amount,
            `Annullato: ${step.label}`
          );
        }
      } else if (toAccountId) {
        withdraw(toAccountId, amount, `Annullato: ${step.label}`);
      }
    } else if (step.type === "TRANSFER") {
      if (fromAccountId && toAccountId) {
        transfer(
          toAccountId,
          fromAccountId,
          amount,
          `Annullato: ${step.label}`
        );
      } else if (toAccountId) {
        withdraw(toAccountId, amount, `Annullato: ${step.label}`);
      }
    }
  };

  // 4. ACTIONS
  const executeStep = (
    strategyId: string, // Unused but kept for API consistency if needed
    stepId: string,
    checkCallback?: (id: string) => boolean
  ) => {
    const taskKey = getTaskKey(stepId);

    // Find the step to execute the transaction
    const step = activeStrategy?.steps.find((s) => s.id === stepId);
    if (step) {
      executeStepTransaction(step);
    }

    contextToggleTask(taskKey);
  };

  const undoStep = (strategyId: string, stepId: string) => {
    const taskKey = getTaskKey(stepId);

    // Find the step to revert the transaction
    const step = activeStrategy?.steps.find((s) => s.id === stepId);
    if (step) {
      revertStepTransaction(step);
    }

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
