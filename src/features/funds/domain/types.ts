import {
  AppConfiguration,
  FinancialState,
  Frequency,
} from "../../../shared/types";
export type { Frequency };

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
