/**
 * Strategy Domain Types
 * Clean Architecture: Domain Layer - Pure business types
 *
 * These types define the Bancomat Inverso strategy engine
 */

import { StepAlertConfig } from "./alertTypes";

export type AmountSource =
  | "TOTAL_INCOME"
  | "SINKING_FUNDS"
  | "LIFESTYLE"
  | "SURPLUS"
  | "CUSTOM"
  | "INCOME_SOURCE";

export type StepType = "INCOME" | "EXPENSE" | "TRANSFER" | "CHECK";

/**
 * A single step in a financial strategy
 */
export interface StrategyStep {
  id: string;
  order: number;
  label: string;
  description: string;
  type: StepType;
  flow: {
    fromAccountId?: string;
    toAccountId?: string;
    fundId?: string; // For operations targeting a fund
    amountSource: AmountSource;
    customAmount?: number;
    incomeSourceId?: string; // Links to a specific Income Source
  };
  scheduledDate?: string; // ISO date string for when this step is scheduled
  isCompleted: boolean;
  alert?: StepAlertConfig; // Optional alert for this step
}

/**
 * Complete strategy definition
 */
export interface Strategy {
  id: string;
  name: string;
  description?: string;
  steps: StrategyStep[];
}

/**
 * Task representation for UI display
 */
export interface StrategyTask {
  id: string;
  step: number;
  label: string;
  targetAmount: number;
  actionType: "CHECK" | "TRANSFER";
  isCompleted: boolean;
}

/**
 * Per-month tracking of step completion
 */
export interface StrategyStepProgress {
  stepId: string;
  isCompleted: boolean;
  completedAt?: number;
}

/**
 * Monthly strategy progress summary
 */
export interface MonthlyStrategyProgress {
  month: number;
  year: number;
  completedSteps: number;
  totalSteps: number;
  isComplete: boolean;
}
