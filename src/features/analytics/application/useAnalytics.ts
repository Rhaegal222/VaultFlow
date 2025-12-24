import { useMemo } from "react";
import { useFinance } from "../../../context/FinanceContext";
import { useDebt } from "../../debt/application/useDebt";
import { useBudget } from "../../budget/application/useBudget";
import {
  NetWorthSnapshot,
  SpendingCategory,
  SavingsRateData,
  AnalyticsSummary,
} from "../domain/types";

// Predefined colors for categories
const CATEGORY_COLORS = [
  "#3b82f6", // blue
  "#10b981", // emerald
  "#f59e0b", // amber
  "#ef4444", // red
  "#8b5cf6", // violet
  "#ec4899", // pink
  "#06b6d4", // cyan
  "#84cc16", // lime
];

export const useAnalytics = () => {
  const { financials, configuration, currentYearData, activeYear } =
    useFinance();
  const { debts } = useDebt();
  const { totalMonthly: totalBudgetMonthly, categories } = useBudget();

  // Calculate current Net Worth
  const currentNetWorth = useMemo(() => {
    let assets = 0;
    let funds = 0;

    if (financials.assetBalances) {
      Object.values(financials.assetBalances).forEach(
        (v: number) => (assets += v)
      );
    }
    if (financials.fundBalances) {
      Object.values(financials.fundBalances).forEach(
        (v: number) => (funds += v)
      );
    }

    const totalDebt = debts.reduce((acc, d) => acc + d.remainingAmount, 0);

    return assets + funds - totalDebt;
  }, [financials, debts]);

  // Get Net Worth History (last N months)
  const getNetWorthHistory = (months: 3 | 6 | 12 = 6): NetWorthSnapshot[] => {
    const history: NetWorthSnapshot[] = [];
    const monthsData = currentYearData?.months || {};

    // Get available months sorted
    const availableMonths = Object.keys(monthsData)
      .map(Number)
      .sort((a, b) => a - b)
      .slice(-months);

    availableMonths.forEach((monthIndex) => {
      const monthData = monthsData[monthIndex];
      if (!monthData) return;

      const totalAssets = Object.values(
        monthData.endingBalances?.assets || {}
      ).reduce((sum: number, val: number) => sum + val, 0);
      const totalFunds = Object.values(
        monthData.endingBalances?.funds || {}
      ).reduce((sum: number, val: number) => sum + val, 0);

      // Debt at that point (approximation - we don't have historical debt yet)
      const totalDebt = debts.reduce((acc, d) => acc + d.remainingAmount, 0);

      history.push({
        date: `${activeYear}-${String(monthIndex + 1).padStart(2, "0")}`,
        totalAssets,
        totalFunds,
        totalDebt,
        netWorth: totalAssets + totalFunds - totalDebt,
      });
    });

    // If no historical data, add current month
    if (history.length === 0) {
      let assets = 0;
      let funds = 0;
      if (financials.assetBalances) {
        Object.values(financials.assetBalances).forEach(
          (v: number) => (assets += v)
        );
      }
      if (financials.fundBalances) {
        Object.values(financials.fundBalances).forEach(
          (v: number) => (funds += v)
        );
      }
      const totalDebt = debts.reduce((acc, d) => acc + d.remainingAmount, 0);
      const now = new Date();
      history.push({
        date: `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(
          2,
          "0"
        )}`,
        totalAssets: assets,
        totalFunds: funds,
        totalDebt,
        netWorth: assets + funds - totalDebt,
      });
    }

    return history;
  };

  // Get Spending Breakdown by Category
  const getSpendingBreakdown = (): SpendingCategory[] => {
    const total = categories.reduce((sum, c) => sum + c.amount, 0);
    if (total === 0) return [];

    return categories.map((cat, index) => ({
      id: cat.id,
      name: cat.name,
      amount: cat.amount,
      percentage: Math.round((cat.amount / total) * 100),
      color: CATEGORY_COLORS[index % CATEGORY_COLORS.length],
    }));
  };

  // Get Savings Rate (simplified - based on budget vs income)
  const getSavingsRate = (): number => {
    const totalIncome = configuration.incomeSources.reduce(
      (sum, src) => sum + src.expectedAmount,
      0
    );
    if (totalIncome === 0) return 0;

    const savingsRate =
      ((totalIncome - totalBudgetMonthly) / totalIncome) * 100;
    return Math.max(0, Math.round(savingsRate));
  };

  // Get Summary Stats
  const getSummary = (): AnalyticsSummary => {
    const history = getNetWorthHistory(3);
    const lastMonth = history.length > 1 ? history[history.length - 2] : null;

    const netWorthChange = lastMonth ? currentNetWorth - lastMonth.netWorth : 0;
    const netWorthChangePercent =
      lastMonth && lastMonth.netWorth !== 0
        ? Math.round((netWorthChange / lastMonth.netWorth) * 100)
        : 0;

    const spending = getSpendingBreakdown();
    const topCategory =
      spending.length > 0
        ? spending.reduce(
            (max, cat) => (cat.amount > max.amount ? cat : max),
            spending[0]
          )
        : null;

    return {
      currentNetWorth,
      netWorthChange,
      netWorthChangePercent,
      avgMonthlySavings: Math.round(
        (currentNetWorth * getSavingsRate()) / 100 / 12
      ),
      topSpendingCategory: topCategory?.name || "N/A",
    };
  };

  return {
    currentNetWorth,
    getNetWorthHistory,
    getSpendingBreakdown,
    getSavingsRate,
    getSummary,
  };
};
