import { useMemo } from "react";
import { useFinance } from "../context/FinanceContext";
import { Strategy, StrategyStep, AmountSource } from "../types";
import { normalizeToMonthly } from "../services/financeService";

export const useStrategy = () => {
  const { configuration, updateConfiguration, recordAssetTransaction } =
    useFinance();
  const { strategies, activeStrategyId, incomeSources, sinkingFunds, profile } =
    configuration;

  const activeStrategy = useMemo(() => {
    return (
      strategies?.find((s) => s.id === activeStrategyId) ||
      strategies?.[0] ||
      null
    );
  }, [strategies, activeStrategyId]);

  const calculateAmount = (source: AmountSource): number => {
    switch (source) {
      case "TOTAL_INCOME":
        return incomeSources.reduce((acc, source) => {
          return (
            acc + normalizeToMonthly(source.expectedAmount, source.frequency)
          );
        }, 0);

      case "SINKING_FUNDS":
        return sinkingFunds.reduce((acc, fund) => {
          const fundTotal = fund.items.reduce(
            (sum, item) => sum + item.monthlyAllocation,
            0
          );
          return acc + fundTotal;
        }, 0);

      case "LIFESTYLE":
        const subsTotal = profile.lifestyle.subscriptions.reduce((acc, sub) => {
          return acc + normalizeToMonthly(sub.cost, sub.frequency);
        }, 0);

        const variableTotal = profile.lifestyle.budgetCategories.reduce(
          (acc, cat) => {
            // Weekly * 52 / 12 for monthly average
            return acc + (cat.weeklyBudget * 52) / 12;
          },
          0
        );

        // Include legacy daily budget if present (though deprecated)
        const legacyDaily = profile.lifestyle.dailyBudget
          ? profile.lifestyle.dailyBudget * 30
          : 0;

        return subsTotal + variableTotal + legacyDaily;

      case "SURPLUS":
        const income = calculateAmount("TOTAL_INCOME");
        const funds = calculateAmount("SINKING_FUNDS");
        const lifestyle = calculateAmount("LIFESTYLE");
        const surplus = income - (funds + lifestyle);
        return Math.max(0, surplus); // Surplus cannot be negative

      case "CUSTOM":
        return 0; // Should use step.customAmount

      default:
        return 0;
    }
  };

  const getStepAmount = (step: StrategyStep): number => {
    if (step.flow.amountSource === "CUSTOM") {
      return step.flow.customAmount || 0;
    }
    return calculateAmount(step.flow.amountSource);
  };

  const executeStep = (strategyId: string, stepId: string) => {
    const strategy = strategies.find((s) => s.id === strategyId);
    if (!strategy) return;

    const step = strategy.steps.find((s) => s.id === stepId);
    if (!step || step.isCompleted) return;

    const amount = getStepAmount(step);

    // Execute Transaction if it's a TRANSFER or EXPENSE/INCOME
    // Execute Transaction if it's a TRANSFER or EXPENSE/INCOME
    if (step.type === "TRANSFER") {
      // 1. Special Handling for SINKING_FUNDS (Multi-destination)
      if (step.flow.amountSource === "SINKING_FUNDS") {
        // Determine Source Account (Fallback to first LIQUIDITY asset if not set)
        const sourceAccountId =
          step.flow.fromAccountId ||
          configuration.assets.find((a) => a.type === "LIQUIDITY")?.id ||
          configuration.assets[0]?.id;

        if (sourceAccountId) {
          sinkingFunds.forEach((fund) => {
            // If fund has a linked logical asset, transfer allocation
            if (fund.linkedAssetId) {
              const monthlyAllocation = fund.items.reduce(
                (sum, item) => sum + item.monthlyAllocation,
                0
              );
              if (monthlyAllocation > 0) {
                recordAssetTransaction(
                  sourceAccountId,
                  monthlyAllocation,
                  "TRANSFER",
                  `Versamento Obiettivo: ${fund.name}`,
                  fund.linkedAssetId
                );
              }
            }
          });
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
      }
    }
    // TODO: Handle INCOME/EXPENSE types if needed (e.g. external income check)
    // For now we assume TRANSFER is the main action

    // Update Step Status
    const updatedStrategies = strategies.map((s) => {
      if (s.id === strategyId) {
        return {
          ...s,
          steps: s.steps.map((st) =>
            st.id === stepId ? { ...st, isCompleted: true } : st
          ),
        };
      }
      return s;
    });

    updateConfiguration({ strategies: updatedStrategies });
  };

  const undoStep = (strategyId: string, stepId: string) => {
    // For now, just uncheck. Reverting transaction is complex (need tx ID).
    // We will just update status.
    const updatedStrategies = strategies.map((s) => {
      if (s.id === strategyId) {
        return {
          ...s,
          steps: s.steps.map((st) =>
            st.id === stepId ? { ...st, isCompleted: false } : st
          ),
        };
      }
      return s;
    });
    updateConfiguration({ strategies: updatedStrategies });
  };

  return {
    activeStrategy,
    strategies,
    calculateAmount,
    getStepAmount,
    executeStep,
    undoStep,
  };
};
