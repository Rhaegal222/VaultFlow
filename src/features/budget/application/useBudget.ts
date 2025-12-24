import { useFinance } from "@context/FinanceContext";
import { BudgetCategory, SubscriptionItem } from "../domain/types";
import {
  calculateTotalVariableMonthly,
  calculateTotalSubsMonthly,
} from "../domain/logic";
import { useDebt } from "../../debt/application/useDebt";

export const useBudget = () => {
  // 1. ACCESS
  const { configuration, updateConfiguration } = useFinance();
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

  // 5. ADVANCED BUDGETING

  // Toggle rollover for a category
  const toggleRollover = (categoryId: string) => {
    const updated = categories.map((c) =>
      c.id === categoryId ? { ...c, rolloverEnabled: !c.rolloverEnabled } : c
    );
    updateLifestyle({ budgetCategories: updated });
  };

  // Apply rollover at end of month (call from strategy or manually)
  const applyRollover = (categoryId: string, unusedAmount: number) => {
    const updated = categories.map((c) => {
      if (c.id !== categoryId || !c.rolloverEnabled) return c;
      const newBalance = (c.rolloverBalance || 0) + unusedAmount;
      return { ...c, rolloverBalance: newBalance };
    });
    updateLifestyle({ budgetCategories: updated });
  };

  // Get effective budget (base + rollover)
  const getEffectiveBudget = (categoryId: string): number => {
    const cat = categories.find((c) => c.id === categoryId);
    if (!cat) return 0;
    return cat.amount + (cat.rolloverBalance || 0);
  };

  return {
    // Data
    categories,
    subscriptions,

    // Computeds
    totalVariableMonthly,
    totalSubsMonthly: totalFixedMonthly, // Mapping totalFixed to totalSubs for compatibility with UI which expects "Fixed Costs"
    totalDebtMonthly,
    totalMonthly,

    // Actions
    saveCategory,
    deleteCategory,
    saveSubscription,
    deleteSubscription,

    // Advanced Budgeting
    toggleRollover,
    applyRollover,
    getEffectiveBudget,
  };
};
