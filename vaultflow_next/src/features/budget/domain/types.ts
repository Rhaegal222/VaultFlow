import { Frequency } from "../../../core/domain/base";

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
 * Allocation type for monthly budget - synced with Strategy module
 */
export enum BudgetAllocationType {
  /** 20% of monthly income */
  PERCENTAGE_20 = "PERCENTAGE_20",
  /** 10% of monthly income */
  PERCENTAGE_10 = "PERCENTAGE_10",
  /** Fixed amount set by user */
  FIXED = "FIXED",
}

/**
 * Budget configuration linking to allocation asset
 * Synced bidirectionally with Strategy module
 */
export interface BudgetConfig {
  /** ID of ALLOCATION asset used for monthly budget */
  budgetAssetId?: string;
  /** Allocation type - percentage or fixed */
  allocationType: BudgetAllocationType;
  /** Fixed amount (used when allocationType is FIXED) */
  fixedAmount?: number;
  /** Manual expenses tracked per month: { "2024-01": [...], "2024-02": [...] } */
  monthlyExpenses: Record<string, BudgetExpense[]>;
}

export interface LifestyleConfig {
  subscriptions: SubscriptionItem[];
  budgetCategories: BudgetCategory[];
  budgetConfig?: BudgetConfig;
}
