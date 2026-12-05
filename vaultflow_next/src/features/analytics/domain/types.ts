export interface NetWorthSnapshot {
  date: string; // ISO date (YYYY-MM)
  totalAssets: number;
  totalFunds: number;
  totalDebt: number;
  netWorth: number; // assets + funds - debt
}

export interface SpendingCategory {
  id: string;
  name: string;
  amount: number;
  percentage: number;
  color: string;
}

export interface SavingsRateData {
  month: string; // YYYY-MM
  income: number;
  expenses: number;
  rate: number; // (income - expenses) / income * 100
}

export interface AnalyticsSummary {
  currentNetWorth: number;
  netWorthChange: number; // vs last month
  netWorthChangePercent: number;
  avgMonthlySavings: number;
  topSpendingCategory: string;
}
