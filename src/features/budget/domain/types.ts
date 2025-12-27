import { Frequency } from "../../../shared/types";

export interface BudgetCategory {
  id: string;
  name: string;
  amount: number;
  frequency: Frequency;
  icon: string;
}

export interface SubscriptionItem {
  id: string;
  name: string;
  cost: number;
  isShared: boolean;
  renewalDay?: number;
  isPaid?: boolean;
  frequency: Frequency;
}

/**
 * Manual expense logged against the monthly budget
 */
export interface BudgetExpense {
  id: string;
  date: string; // ISO date
  amount: number;
  description: string;
  categoryId?: string; // Optional link to BudgetCategory
}

/**
 * Budget configuration linking to allocation asset
 */
export interface BudgetConfig {
  /** ID of ALLOCATION asset used for monthly budget */
  budgetAssetId?: string;
  /** Monthly budget target amount */
  monthlyTarget: number;
  /** Manual expenses tracked per month: { "2024-01": [...], "2024-02": [...] } */
  monthlyExpenses: Record<string, BudgetExpense[]>;
}

export interface LifestyleConfig {
  subscriptions: SubscriptionItem[];
  budgetCategories: BudgetCategory[];
  budgetConfig?: BudgetConfig;
}
