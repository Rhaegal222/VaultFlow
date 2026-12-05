"use client";

import { useMemo, useCallback } from "react";
import { useFinance } from "../context/FinanceContext";
import {
  Strategy,
  StrategyStep,
  AmountSource,
  StrategyStepProgress,
} from "../types";
import {
  normalizeToMonthly,
  calculateTotalVehicles,
} from "../services/financeService";

// Utility: Round to 2 decimals for currency display
const roundCurrency = (amount: number): number =>
  Math.round(amount * 100) / 100;

export const useStrategy = () => {
  const {
    configuration,
    viewMonth,
    activeYear,
    toggleTask,
    recordAssetTransaction,
    addNotification,
  } = useFinance();

  // Access current year data to read monthly progress
  const { strategies, activeStrategyId, incomeSources, sinkingFunds, profile } =
    configuration;

  // Get current month's strategy progress from context
  // This is now handled by FinanceContext's derived financials

  const activeStrategy = useMemo(() => {
    return (
      strategies?.find((s) => s.id === activeStrategyId) ||
      strategies?.[0] ||
      null
    );
  }, [strategies, activeStrategyId]);

  const getStepProgress = useCallback(
    (stepId: string): StrategyStepProgress | undefined => {
      // This reads from the financials which is derived from currentMonthData
      // We need to access the raw months data - for now use toggleTask approach
      return undefined; // Will be checked via isStepCompleted
    },
    []
  );

  // Calculate amount for a given source (with currency rounding)
  const calculateAmount = useCallback(
    (source: AmountSource): number => {
      let amount = 0;

      switch (source) {
        case "TOTAL_INCOME":
          amount = incomeSources.reduce((acc, src) => {
            return acc + normalizeToMonthly(src.expectedAmount, src.frequency);
          }, 0);
          break;

        case "SINKING_FUNDS":
          amount = sinkingFunds.reduce((acc, fund) => {
            const fundTotal = fund.items.reduce(
              (sum, item) => sum + item.monthlyAllocation,
              0
            );
            return acc + fundTotal;
          }, 0);
          break;

        case "LIFESTYLE":
          const subsTotal = profile.lifestyle.subscriptions.reduce(
            (acc, sub) => acc + normalizeToMonthly(sub.cost, sub.frequency),
            0
          );
          const variableTotal = profile.lifestyle.budgetCategories.reduce(
            (acc, cat) => acc + normalizeToMonthly(cat.amount, cat.frequency),
            0
          );
          // V3.1: Include vehicle costs from Garage module
          const vehicleCosts = calculateTotalVehicles(configuration);
          amount = subsTotal + variableTotal + vehicleCosts;
          break;

        case "SURPLUS":
          const income = calculateAmount("TOTAL_INCOME");
          const funds = calculateAmount("SINKING_FUNDS");
          const lifestyle = calculateAmount("LIFESTYLE");
          amount = Math.max(0, income - funds - lifestyle);
          break;

        case "CUSTOM":
          amount = 0; // Should use step.customAmount
          break;

        default:
          amount = 0;
      }

      return roundCurrency(amount);
    },
    [incomeSources, sinkingFunds, profile, configuration]
  );

  // Get step amount with currency rounding
  const getStepAmount = useCallback(
    (step: StrategyStep): number => {
      if (step.flow.amountSource === "CUSTOM") {
        return roundCurrency(step.flow.customAmount || 0);
      }
      return calculateAmount(step.flow.amountSource);
    },
    [calculateAmount]
  );

  const isStepCompleted = useCallback(
    (stepId: string): boolean => {
      // Use the toggleTask key format: "monthIndex_stepId"
      const taskKey = `${viewMonth}_${stepId}`;
      // This is checked via the FinanceContext's derived financials.monthlyTasks
      // For now, we'll pass this check to the component level
      return false; // Will be overridden by component checking financials
    },
    [viewMonth]
  );

  const canExecuteStep = useCallback(
    (
      stepOrder: number,
      checkProgress: (stepId: string) => boolean
    ): boolean => {
      if (!activeStrategy) return false;

      // All previous steps must be completed
      const previousSteps = activeStrategy.steps.filter(
        (s) => s.order < stepOrder
      );
      return previousSteps.every((s) => checkProgress(s.id));
    },
    [activeStrategy]
  );

  // Execute a strategy step
  const executeStep = useCallback(
    (
      strategyId: string,
      stepId: string,
      checkProgress?: (stepId: string) => boolean
    ) => {
      const strategy = strategies.find((s) => s.id === strategyId);
      if (!strategy) return;

      const step = strategy.steps.find((s) => s.id === stepId);
      if (!step) return;

      if (checkProgress && !canExecuteStep(step.order, checkProgress)) {
        addNotification(
          "ALERT",
          "Step Bloccato",
          "Completa gli step precedenti prima di procedere."
        );
        return;
      }

      const amount = getStepAmount(step);

      // Execute Transaction if it's a TRANSFER
      if (step.type === "TRANSFER") {
        // 1. Special Handling for SINKING_FUNDS (Multi-destination)
        if (step.flow.amountSource === "SINKING_FUNDS") {
          const sourceAccountId =
            step.flow.fromAccountId ||
            configuration.assets.find((a) => a.type === "LIQUIDITY")?.id ||
            configuration.assets[0]?.id;

          if (sourceAccountId) {
            let transferCount = 0;
            sinkingFunds.forEach((fund) => {
              if (fund.linkedAssetId) {
                const monthlyAllocation = roundCurrency(
                  fund.items.reduce(
                    (sum, item) => sum + item.monthlyAllocation,
                    0
                  )
                );
                if (monthlyAllocation > 0) {
                  recordAssetTransaction(
                    sourceAccountId,
                    monthlyAllocation,
                    "TRANSFER",
                    `Versamento: ${fund.name}`,
                    fund.linkedAssetId
                  );
                  transferCount++;
                }
              }
            });

            if (transferCount > 0) {
              addNotification(
                "MILESTONE",
                "Fondi Allocati",
                `${transferCount} trasferimenti eseguiti verso i fondi obiettivo.`
              );
            }
          }
        }
        // 2. Standard Handling (Single Destination)
        else if (step.flow.fromAccountId && step.flow.toAccountId) {
          recordAssetTransaction(
            step.flow.fromAccountId,
            amount,
            "TRANSFER",
            step.label,
            step.flow.toAccountId
          );
          addNotification(
            "MILESTONE",
            "Trasferimento Eseguito",
            `${step.label}: €${amount.toFixed(2)}`
          );
        }
      }

      const taskKey = `${viewMonth}_${stepId}`;
      toggleTask(taskKey);
    },
    [
      strategies,
      configuration,
      sinkingFunds,
      viewMonth,
      getStepAmount,
      canExecuteStep,
      recordAssetTransaction,
      toggleTask,
      addNotification,
    ]
  );

  // Undo a step (revert transaction and uncheck)
  const undoStep = useCallback(
    (strategyId: string, stepId: string) => {
      const strategy = strategies.find((s) => s.id === strategyId);
      if (!strategy) return;

      const step = strategy.steps.find((s) => s.id === stepId);
      if (!step) return;

      const amount = getStepAmount(step);

      // Revert Transaction if it's a TRANSFER
      if (step.type === "TRANSFER") {
        // 1. Special Handling for SINKING_FUNDS (Multi-destination)
        if (step.flow.amountSource === "SINKING_FUNDS") {
          const sourceAccountId =
            step.flow.fromAccountId ||
            configuration.assets.find((a) => a.type === "LIQUIDITY")?.id ||
            configuration.assets[0]?.id;

          if (sourceAccountId) {
            let revertCount = 0;
            sinkingFunds.forEach((fund) => {
              if (fund.linkedAssetId) {
                const monthlyAllocation = roundCurrency(
                  fund.items.reduce(
                    (sum, item) => sum + item.monthlyAllocation,
                    0
                  )
                );
                if (monthlyAllocation > 0) {
                  // INVERSE: Transfer from Fund Asset back to Source
                  recordAssetTransaction(
                    fund.linkedAssetId,
                    monthlyAllocation,
                    "TRANSFER",
                    `Annullato: Versamento ${fund.name}`,
                    sourceAccountId
                  );
                  revertCount++;
                }
              }
            });

            if (revertCount > 0) {
              addNotification(
                "TIP",
                "Operazione Annullata",
                `Storno eseguito per ${revertCount} fondi.`
              );
            }
          }
        }
        // 2. Standard Handling (Single Destination)
        else if (step.flow.fromAccountId && step.flow.toAccountId) {
          // INVERSE: Transfer from Dest back to Source
          recordAssetTransaction(
            step.flow.toAccountId,
            amount,
            "TRANSFER",
            `Annullato: ${step.label}`,
            step.flow.fromAccountId
          );
          addNotification(
            "TIP",
            "Operazione Annullata",
            `Storno: ${step.label} (€${amount.toFixed(2)})`
          );
        }
      }

      const taskKey = `${viewMonth}_${stepId}`;
      toggleTask(taskKey);
    },
    [
      strategies,
      configuration,
      sinkingFunds,
      viewMonth,
      getStepAmount,
      recordAssetTransaction,
      toggleTask,
      addNotification,
    ]
  );

  return {
    activeStrategy,
    strategies,
    viewMonth,
    activeYear,
    calculateAmount,
    getStepAmount,
    isStepCompleted,
    canExecuteStep,
    executeStep,
    undoStep,
    roundCurrency,
  };
};
