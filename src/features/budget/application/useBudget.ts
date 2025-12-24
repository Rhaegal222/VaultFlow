import { useFinance } from "@context/FinanceContext";
import { BudgetCategory, SubscriptionItem } from "../domain/types";
import {
  calculateTotalVariableMonthly,
  calculateTotalSubsMonthly,
} from "../domain/logic";

export const useBudget = () => {
  // 1. ACCESS
  const { configuration, updateConfiguration } = useFinance();
  const { profile } = configuration;
  const { lifestyle } = profile;

  // 2. SELECT
  const categories = lifestyle.budgetCategories || [];
  const subscriptions = lifestyle.subscriptions || [];

  // 3. COMPUTE
  const totalVariableMonthly = calculateTotalVariableMonthly(categories);
  const totalSubsMonthly = calculateTotalSubsMonthly(subscriptions);
  const totalMonthly = totalVariableMonthly + totalSubsMonthly;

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

  return {
    // Data
    categories,
    subscriptions,

    // Computeds
    totalVariableMonthly,
    totalSubsMonthly,
    totalMonthly,

    // Actions
    saveCategory,
    deleteCategory,
    saveSubscription,
    deleteSubscription,
  };
};
