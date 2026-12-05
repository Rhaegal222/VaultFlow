import { Frequency } from "../../../core/domain/base";
// Removed AppConfiguration unused or import from core

export type FundSubItem = {
  id: string;
  label: string; // Changed from name to label
  nominalAmount: number; // Changed from targetAmount
  monthlyAllocation: number;
  frequency: Frequency;
  isEssential: boolean;
  currentBalance?: number;
  dueDate?: string;
};

export interface SinkingFund {
  id: string;
  name: string;
  icon?: string;
  items: FundSubItem[];
  targetAmount?: number;
  /** @deprecated Use globalBalances.funds[id] instead - kept for migration */
  currentBalance?: number;
  linkedVehicleId?: string;
  linkedAssetId?: string;
  lastAllocated?: string;
  deadline?: string;
}

// Domain-specific input for creating/editing funds
export interface CreateFundInput {
  name: string;
  icon?: string;
  items: Omit<FundSubItem, "id">[];
}

// --- Financial Goals & Scenario Comparison ---
// Reusable "goal with scenario comparison" feature: model month-by-month how
// a balance evolves under several scenarios (e.g. "optimistic income + option A"
// vs "conservative income + option B"), each with its own income/expenses and
// one-off costs, to see which month each scenario crosses a target amount.

/**
 * A one-off cost or inflow applied at a specific month offset, e.g. a car
 * down payment at month_offset 0 (immediately).
 */
export interface OneTimeCost {
  id: string;
  monthOffset: number;
  /** Negative for a cost/expense, positive for an inflow. */
  amount: number;
  label?: string;
}

/**
 * One "what if" branch of a goal, e.g. "Reddito base + opzione A".
 */
export interface GoalScenario {
  id: string;
  name: string;
  monthlyIncome: number;
  monthlyFixedExpenses: number;
  oneTimeCosts: OneTimeCost[];
  notes?: string;
}

/**
 * A financial goal with a target amount and 2-4 comparison scenarios,
 * e.g. "rebuild emergency fund above €10,000 after buying a car".
 */
export interface FinancialGoal {
  id: string;
  name: string;
  targetAmount: number;
  targetDate?: string; // YYYY-MM-DD
  startingBalance: number;
  scenarios: GoalScenario[];
  createdAt?: string;
  updatedAt?: string;
}
