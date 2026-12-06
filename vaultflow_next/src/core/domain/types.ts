import { IncomeSource } from "../../features/income/domain/types";
import { AssetAccount } from "../../features/assets/domain/types";
import { SinkingFund, FinancialGoal } from "../../features/funds/domain/types";
import { Strategy, StrategyStepProgress } from "../../features/strategy/domain/types";
import { Transaction } from "../../features/transactions/domain/types";
import { DebtItem } from "../../features/debt/domain/types";

export interface Notification {
    id: string;
    type: "ALERT" | "TIP" | "MILESTONE" | "TASK";
    title: string;
    message: string;
    isRead: boolean;
    timestamp: number;
}

import { Vehicle } from "../../features/garage/domain/types";
import { LifestyleConfig } from "../../features/budget/domain/types";

export interface UserProfile {
    lifestyle: LifestyleConfig;
    vehicles: Vehicle[];
}

export interface AppConfiguration {
    currentYear: number;
    language: "it" | "en" | "de" | "es" | "fr";
    country: string;
    currency: string;
    incomeSources: IncomeSource[];
    assets: AssetAccount[];
    sinkingFunds: SinkingFund[];
    financialGoals: FinancialGoal[];
    debts: DebtItem[];
    profile: UserProfile;
    strategies: Strategy[];
    activeStrategyId?: string;
    lastYearNetWorth: number;
}

import { MonthStatus } from "./base";

export interface MonthlyData {
    monthIndex: number;
    status: MonthStatus;
    endingBalances: {
        assets: Record<string, number>;
        funds: Record<string, number>;
    };
    strategyProgress: StrategyStepProgress[];
    transactions?: Transaction[];
    interestApplied?: Record<string, number>;
}

export interface FinancialState {
    assetBalances: Record<string, number>;
    fundBalances: Record<string, number>;
    monthlyTasks: Record<string, boolean>;
}

export interface YearlyData {
    configuration: AppConfiguration;
    months: Record<number, MonthlyData>;
    isFinalized: boolean;
    globalBalances: {
        funds: Record<string, number>;
        assets: Record<string, number>;
    };
    financials?: FinancialState;
    transactions?: Transaction[];
}

export interface ProtocolData {
    meta: {
        version: string;
        timestamp: number;
    };
    activeYear: number;
    yearsData: Record<number, YearlyData>;
    notifications: Notification[];
    auctions?: any[]; // Fix if auctions module exists
}

export interface ConfigExportData {
    meta: {
        type: "CONFIG_ONLY";
        version: string;
        timestamp: number;
    };
    data: Partial<AppConfiguration>;
}
