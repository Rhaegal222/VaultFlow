"use client";

import { useFinance } from "@context/FinanceContext";
import {
  BudgetCategory,
  SubscriptionItem,
  BudgetExpense,
  BudgetConfig,
  BudgetAllocationType,
} from "../domain/types";
import {
  calculateTotalVariableMonthly,
  calculateTotalSubsMonthly,
} from "../domain/logic";
import { useDebt } from "../../debt/application/useDebt";
import { generateId } from "../../../shared/utils";

export const useBudget = () => {
  // 1. ACCESS
  const { configuration, updateConfiguration, financials } = useFinance();
  const { profile } = configuration;
  const { lifestyle } = profile;
  const { getTotalMonthlyDebtMetrics } = useDebt(); // Access debt metrics

  // 2. SELECT
  const categories = lifestyle.budgetCategories || [];
  const subscriptions = lifestyle.subscriptions || [];

  // 3. COMPUTE
  const totalVariableMonthly = calculateTotalVariableMonthly(categories);
  const totalSubsMonthly = calculateTotalSubsMonthly(subscriptions);
  const totalDebtMonthly = getTotalMonthlyDebtMetrics(); // Get debt total

  // Total fixed = Subs + Debt
  const totalFixedMonthly = totalSubsMonthly + totalDebtMonthly;
  const totalMonthly = totalVariableMonthly + totalFixedMonthly;

  // Helper for updates
  const updateLifestyle = (updates: Partial<typeof lifestyle>) => {
    updateConfiguration({
      profile: {
        ...profile,
        lifestyle: { ...lifestyle, ...updates },
      },
    });
  };

  // 4. ACTIONS
  const saveCategory = (category: BudgetCategory) => {
    const existing = categories.find((c) => c.id === category.id);
    let updated: BudgetCategory[];
    if (existing) {
      updated = categories.map((c) => (c.id === category.id ? category : c));
    } else {
      updated = [...categories, category];
    }
    updateLifestyle({ budgetCategories: updated });
  };

  const deleteCategory = (id: string) => {
    const updated = categories.filter((c) => c.id !== id);
    updateLifestyle({ budgetCategories: updated });
  };

  const saveSubscription = (subscription: SubscriptionItem) => {
    const existing = subscriptions.find((s) => s.id === subscription.id);
    let updated: SubscriptionItem[];
    if (existing) {
      updated = subscriptions.map((s) =>
        s.id === subscription.id ? subscription : s
      );
    } else {
      updated = [...subscriptions, subscription];
    }
    updateLifestyle({ subscriptions: updated });
  };

  const deleteSubscription = (id: string) => {
    const updated = subscriptions.filter((s) => s.id !== id);
    updateLifestyle({ subscriptions: updated });
  };

  // 5. BUDGET TRACKING (replaces old rollover logic)

  // Get budget config (or default)
  const budgetConfig: BudgetConfig = lifestyle.budgetConfig || {
    allocationType: BudgetAllocationType.FIXED,
    fixedAmount: 0,
    monthlyExpenses: {},
  };

  // Get total monthly income for percentage calculations
  const totalMonthlyIncome =
    configuration.incomeSources?.reduce(
      (sum, inc) => sum + (inc.expectedAmount || 0),
      0
    ) || 0;

  /**
   * Calculate monthly budget target based on allocation type
   */
  const getMonthlyBudgetTarget = (): number => {
    switch (budgetConfig.allocationType) {
      case BudgetAllocationType.PERCENTAGE_20:
        return totalMonthlyIncome * 0.2;
      case BudgetAllocationType.PERCENTAGE_10:
        return totalMonthlyIncome * 0.1;
      case BudgetAllocationType.FIXED:
      default:
        return budgetConfig.fixedAmount || 0;
    }
  };

  // Get current month key for expense tracking
  const getCurrentMonthKey = (): string => {
    const now = new Date();
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(
      2,
      "0"
    )}`;
  };

  /**
   * Get allocated balance from linked ALLOCATION asset
   */
  const getAllocatedBalance = (): number => {
    if (!budgetConfig.budgetAssetId) return 0;
    const assetBalance = financials.assetBalances?.[budgetConfig.budgetAssetId];
    return assetBalance || 0;
  };

  /**
   * Get expenses for current month
   */
  const getCurrentMonthExpenses = (): BudgetExpense[] => {
    const key = getCurrentMonthKey();
    return budgetConfig.monthlyExpenses[key] || [];
  };

  /**
   * Get total spent this month (manual expenses)
   */
  const getSpentThisMonth = (): number => {
    return getCurrentMonthExpenses().reduce((sum, exp) => sum + exp.amount, 0);
  };

  /**
   * Get available budget = allocated - spent - BNPL installments
   */
  const getAvailableBudget = (): number => {
    const allocated = getAllocatedBalance();
    const spent = getSpentThisMonth();
    const bnplCommitment = getTotalMonthlyDebtMetrics();
    return allocated - spent - bnplCommitment;
  };

  /**
   * Add a manual expense
   */
  const addExpense = (
    amount: number,
    description: string,
    categoryId?: string
  ) => {
    const key = getCurrentMonthKey();
    const newExpense: BudgetExpense = {
      id: generateId(),
      date: new Date().toISOString(),
      amount,
      description,
      categoryId,
    };
    const existingExpenses = budgetConfig.monthlyExpenses[key] || [];
    const updatedConfig: BudgetConfig = {
      ...budgetConfig,
      monthlyExpenses: {
        ...budgetConfig.monthlyExpenses,
        [key]: [...existingExpenses, newExpense],
      },
    };
    updateLifestyle({ budgetConfig: updatedConfig });
  };

  /**
   * Delete an expense
   */
  const deleteExpense = (expenseId: string) => {
    const key = getCurrentMonthKey();
    const expenses = budgetConfig.monthlyExpenses[key] || [];
    const updatedExpenses = expenses.filter((e) => e.id !== expenseId);
    const updatedConfig: BudgetConfig = {
      ...budgetConfig,
      monthlyExpenses: {
        ...budgetConfig.monthlyExpenses,
        [key]: updatedExpenses,
      },
    };
    updateLifestyle({ budgetConfig: updatedConfig });
  };

  /**
   * Update budget config (e.g., link to asset)
   */
  const updateBudgetConfig = (updates: Partial<BudgetConfig>) => {
    const updatedConfig: BudgetConfig = { ...budgetConfig, ...updates };
    updateLifestyle({ budgetConfig: updatedConfig });
  };

  return {
    // Data
    categories,
    subscriptions,
    budgetConfig,

    // Computeds
    totalVariableMonthly,
    totalSubsMonthly: totalFixedMonthly, // Mapping totalFixed to totalSubs for compatibility with UI which expects "Fixed Costs"
    totalDebtMonthly,
    totalMonthly,

    // Budget Tracking
    getAllocatedBalance,
    getCurrentMonthExpenses,
    getSpentThisMonth,
    getAvailableBudget,
    getMonthlyBudgetTarget,
    totalMonthlyIncome,
    addExpense,
    deleteExpense,
    updateBudgetConfig,

    // Actions
    saveCategory,
    deleteCategory,
    saveSubscription,
    deleteSubscription,
  };
};
