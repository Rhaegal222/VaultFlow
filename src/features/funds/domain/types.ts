import {
  AppConfiguration,
  FinancialState,
  Frequency,
} from "../../../shared/types";
export type { Frequency };

export type FundSubItem = {
  id: string;
  name: string;
  targetAmount?: number;
  monthlyAllocation?: number;
  currentBalance?: number; // V3.2: Granular tracking
  dueDate?: string; // V3.2: Optional due date for item
};

export interface SinkingFund {
  id: string;
  name: string;
  icon?: string;
  items: FundSubItem[];
  targetAmount?: number;
  currentBalance: number;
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
