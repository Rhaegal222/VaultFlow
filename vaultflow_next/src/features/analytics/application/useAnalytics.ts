"use client";

/**
 * Analytics Application Hook
 * Clean Architecture: Application Layer
 *
 * Provides REALISTIC analytics based on actual transaction data.
 */

import { useMemo } from "react";
import { useFinance } from "../../../context/FinanceContext";
import { useDebt } from "../../debt/application/useDebt";
import { useGarage } from "../../garage/application/useGarage";
import {
  NetWorthSnapshot,
  SpendingCategory,
  AnalyticsSummary,
} from "../domain/types";
import { Transaction } from "../../../shared/types";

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
  "#f97316", // orange
  "#14b8a6", // teal
];

export const useAnalytics = () => {
  const { financials, configuration, currentYearData, activeYear, viewMonth } =
    useFinance();
  const { debts } = useDebt();
  const { getTotalMaintenanceCost } = useGarage();

  // Get all transactions for the current year
  const transactions = useMemo(
    () => currentYearData?.transactions || [],
    [currentYearData]
  );

  // --- ACTUAL DATA CALCULATIONS ---

  /**
   * Get actual income from INCOME transactions for a specific month
   */
  const getActualMonthlyIncome = (month?: number): number => {
    const targetMonth = month ?? viewMonth;
    return transactions
      .filter((tx) => {
        const txMonth = new Date(tx.date).getMonth();
        return tx.type === "INCOME" && txMonth === targetMonth;
      })
      .reduce((sum, tx) => sum + tx.amount, 0);
  };

  /**
   * Get actual expenses from EXPENSE transactions for a specific month
   */
  const getActualMonthlyExpenses = (month?: number): number => {
    const targetMonth = month ?? viewMonth;
    return transactions
      .filter((tx) => {
        const txMonth = new Date(tx.date).getMonth();
        return tx.type === "EXPENSE" && txMonth === targetMonth;
      })
      .reduce((sum, tx) => sum + tx.amount, 0);
  };

  /**
   * Get actual spending breakdown by category from transactions
   */
  const getActualSpendingByCategory = (
    months: number = 1
  ): SpendingCategory[] => {
    const startMonth = Math.max(0, viewMonth - months + 1);

    // Filter expense transactions in range
    const expenseTransactions = transactions.filter((tx) => {
      const txMonth = new Date(tx.date).getMonth();
      return (
        tx.type === "EXPENSE" && txMonth >= startMonth && txMonth <= viewMonth
      );
    });

    if (expenseTransactions.length === 0) return [];

    // Group by category
    const categoryMap: Record<string, number> = {};
    expenseTransactions.forEach((tx) => {
      const category = tx.category || "Altro";
      categoryMap[category] = (categoryMap[category] || 0) + tx.amount;
    });

    const total = Object.values(categoryMap).reduce((a, b) => a + b, 0);

    // Convert to SpendingCategory array
    return Object.entries(categoryMap)
      .map(([name, amount], index) => ({
        id: name.toLowerCase().replace(/\s+/g, "_"),
        name,
        amount,
        percentage: total > 0 ? Math.round((amount / total) * 100) : 0,
        color: CATEGORY_COLORS[index % CATEGORY_COLORS.length],
      }))
      .sort((a, b) => b.amount - a.amount);
  };

  /**
   * Get REAL savings rate based on actual transactions
   */
  const getRealSavingsRate = (months: number = 1): number => {
    let totalIncome = 0;
    let totalExpenses = 0;

    for (let m = Math.max(0, viewMonth - months + 1); m <= viewMonth; m++) {
      totalIncome += getActualMonthlyIncome(m);
      totalExpenses += getActualMonthlyExpenses(m);
    }

    if (totalIncome === 0) return 0;

    const savingsRate = ((totalIncome - totalExpenses) / totalIncome) * 100;
    return Math.round(Math.max(-100, Math.min(100, savingsRate)));
  };

  // --- NET WORTH CALCULATIONS ---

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

  /**
   * Get Net Worth History (last N months)
   */
  const getNetWorthHistory = (
    months: 3 | 6 | 12 | "all" = 6
  ): NetWorthSnapshot[] => {
    const history: NetWorthSnapshot[] = [];
    const monthsData = currentYearData?.months || {};

    // Get available months sorted
    let availableMonths = Object.keys(monthsData)
      .map(Number)
      .sort((a, b) => a - b);

    if (months !== "all") {
      availableMonths = availableMonths.slice(-months);
    }

    availableMonths.forEach((monthIndex) => {
      const monthData = monthsData[monthIndex];
      if (!monthData) return;

      const totalAssets = Object.values(
        monthData.endingBalances?.assets || {}
      ).reduce((sum: number, val: number) => sum + val, 0);
      const totalFunds = Object.values(
        monthData.endingBalances?.funds || {}
      ).reduce((sum: number, val: number) => sum + val, 0);

      // Debt at that point (approximation)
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

  /**
   * Get year-over-year comparison data
   * Note: Currently only works for active year since yearsData is internal to FinanceContext
   */
  const getYearComparison = (
    year1: number,
    year2: number
  ): { year1Data: NetWorthSnapshot[]; year2Data: NetWorthSnapshot[] } => {
    // For now, only return data for the active year
    // Full year comparison would require exposing yearsData from FinanceContext
    const getYearHistory = (year: number): NetWorthSnapshot[] => {
      if (year !== activeYear) return [];
      return getNetWorthHistory("all");
    };

    return {
      year1Data: getYearHistory(year1),
      year2Data: getYearHistory(year2),
    };
  };

  // --- SUMMARY ---

  const getSummary = (): AnalyticsSummary => {
    const history = getNetWorthHistory(3);
    const lastMonth = history.length > 1 ? history[history.length - 2] : null;

    const netWorthChange = lastMonth ? currentNetWorth - lastMonth.netWorth : 0;
    const netWorthChangePercent =
      lastMonth && lastMonth.netWorth !== 0
        ? Math.round((netWorthChange / Math.abs(lastMonth.netWorth)) * 100)
        : 0;

    const spending = getActualSpendingByCategory(1);
    const topCategory = spending.length > 0 ? spending[0] : null;

    // Calculate average monthly savings from actual data
    const monthsWithData = Math.min(viewMonth + 1, 6);
    let totalSavings = 0;
    for (
      let m = Math.max(0, viewMonth - monthsWithData + 1);
      m <= viewMonth;
      m++
    ) {
      totalSavings += getActualMonthlyIncome(m) - getActualMonthlyExpenses(m);
    }
    const avgMonthlySavings = Math.round(totalSavings / monthsWithData);

    return {
      currentNetWorth,
      netWorthChange,
      netWorthChangePercent,
      avgMonthlySavings,
      topSpendingCategory: topCategory?.name || "N/A",
    };
  };

  // --- LEGACY COMPATIBILITY ---

  // Keep old function names for backward compatibility
  const getSpendingBreakdown = () => getActualSpendingByCategory(1);
  const getSavingsRate = () => getRealSavingsRate(1);

  return {
    // Core data
    currentNetWorth,
    transactions,

    // Actual data functions
    getActualMonthlyIncome,
    getActualMonthlyExpenses,
    getActualSpendingByCategory,
    getRealSavingsRate,

    // Net worth functions
    getNetWorthHistory,
    getYearComparison,

    // Summary
    getSummary,

    // Garage integration
    garageMonthlyCost: getTotalMaintenanceCost(),

    // Legacy compatibility
    getSpendingBreakdown,
    getSavingsRate,
  };
};
