import { Frequency } from "../../../shared/types";

export interface BudgetCategory {
  id: string;
  name: string;
  amount: number;
  frequency: Frequency;
  icon: string;
  rolloverEnabled?: boolean; // Allow unused budget to roll over
  rolloverBalance?: number; // Accumulated rollover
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

export interface LifestyleConfig {
  subscriptions: SubscriptionItem[];
  budgetCategories: BudgetCategory[];
}
