"use client";

/**
 * Projections Application Hook
 * Clean Architecture: Application Layer
 *
 * Provides realistic future projections based on historical trends.
 */

import { useMemo } from "react";
import { useAnalytics } from "./useAnalytics";
import type { NetWorthSnapshot } from "../domain/types";
import { useDebt } from "../../debt/application/useDebt";
import { useFunds } from "../../funds/application/useFunds";
import { useFinance } from "../../../context/FinanceContext";

export interface ProjectionPoint {
  date: string;
  netWorth: number;
  isProjected: boolean;
  confidenceLow?: number;
  confidenceHigh?: number;
}

export interface GoalProjection {
  fundId: string;
  fundName: string;
  currentBalance: number;
  targetAmount: number;
  monthlyContribution: number;
  estimatedCompletionDate: string | null;
  monthsToCompletion: number | null;
}

export interface DebtPayoffProjection {
  debtId: string;
  debtLabel: string;
  remainingAmount: number;
  monthlyPayment: number;
  estimatedPayoffDate: string | null;
  monthsToPayoff: number | null;
}

export const useProjections = () => {
  const { getNetWorthHistory, getSummary, viewMonth } = useAnalytics() as any;
  const { debts } = useDebt();
  const { funds, getFundBalance } = useFunds();
  const { activeYear } = useFinance();

  /**
   * Calculate average monthly savings from historical data
   */
  const getAverageMonthlySavings = (): number => {
    const history = getNetWorthHistory(6);
    if (history.length < 2) return 0;

    let totalChange = 0;
    for (let i = 1; i < history.length; i++) {
      totalChange += history[i].netWorth - history[i - 1].netWorth;
    }

    return Math.round(totalChange / (history.length - 1));
  };

  /**
   * Calculate variance in monthly savings (for confidence intervals)
   */
  const getSavingsVariance = (): number => {
    const history = getNetWorthHistory(6);
    if (history.length < 3) return 0;

    const changes: number[] = [];
    for (let i = 1; i < history.length; i++) {
      changes.push(history[i].netWorth - history[i - 1].netWorth);
    }

    const avg = changes.reduce((a, b) => a + b, 0) / changes.length;
    const squaredDiffs = changes.map((c) => Math.pow(c - avg, 2));
    const variance = squaredDiffs.reduce((a, b) => a + b, 0) / changes.length;

    return Math.sqrt(variance); // Standard deviation
  };

  /**
   * Project net worth for the next N months
   */
  const getNetWorthProjection = (months: number = 12): ProjectionPoint[] => {
    const history = getNetWorthHistory(6);
    const avgSavings = getAverageMonthlySavings();
    const stdDev = getSavingsVariance();

    const points: ProjectionPoint[] = [];

    // Add historical points
    history.forEach((h: NetWorthSnapshot) => {
      points.push({
        date: h.date,
        netWorth: h.netWorth,
        isProjected: false,
      });
    });

    // Project future months
    const lastPoint = history[history.length - 1];
    let projectedNetWorth = lastPoint?.netWorth || 0;
    const lastDate = lastPoint ? new Date(lastPoint.date + "-01") : new Date();

    for (let i = 1; i <= months; i++) {
      const futureDate = new Date(lastDate);
      futureDate.setMonth(futureDate.getMonth() + i);

      projectedNetWorth += avgSavings;

      // Confidence interval widens over time
      const confidenceMultiplier = Math.sqrt(i) * 1.96; // 95% confidence

      points.push({
        date: `${futureDate.getFullYear()}-${String(
          futureDate.getMonth() + 1
        ).padStart(2, "0")}`,
        netWorth: projectedNetWorth,
        isProjected: true,
        confidenceLow: projectedNetWorth - confidenceMultiplier * stdDev,
        confidenceHigh: projectedNetWorth + confidenceMultiplier * stdDev,
      });
    }

    return points;
  };

  /**
   * Estimate when each fund will reach its target
   */
  const getGoalProjections = (): GoalProjection[] => {
    return funds.map((fund) => {
      const currentBalance = getFundBalance(fund.id);
      const targetAmount = fund.targetAmount || 0;
      const monthlyContribution = fund.items.reduce(
        (sum, item) => sum + (item.monthlyAllocation || 0),
        0
      );

      let estimatedCompletionDate: string | null = null;
      let monthsToCompletion: number | null = null;

      if (monthlyContribution > 0 && targetAmount > currentBalance) {
        const remaining = targetAmount - currentBalance;
        monthsToCompletion = Math.ceil(remaining / monthlyContribution);

        const completionDate = new Date();
        completionDate.setMonth(completionDate.getMonth() + monthsToCompletion);
        estimatedCompletionDate = completionDate.toISOString().slice(0, 7);
      } else if (currentBalance >= targetAmount) {
        monthsToCompletion = 0;
        estimatedCompletionDate = "Completato";
      }

      return {
        fundId: fund.id,
        fundName: fund.name,
        currentBalance,
        targetAmount,
        monthlyContribution,
        estimatedCompletionDate,
        monthsToCompletion,
      };
    });
  };

  /**
   * Estimate when each debt will be paid off
   */
  const getDebtPayoffProjections = (): DebtPayoffProjection[] => {
    return debts.map((debt) => {
      const remainingAmount = debt.remainingAmount || 0;
      const monthlyPayment = debt.installmentPlan?.amountPerInstallment || 0;

      let estimatedPayoffDate: string | null = null;
      let monthsToPayoff: number | null = null;

      if (monthlyPayment > 0 && remainingAmount > 0) {
        // Simple calculation (ignoring interest for now)
        monthsToPayoff = Math.ceil(remainingAmount / monthlyPayment);

        const payoffDate = new Date();
        payoffDate.setMonth(payoffDate.getMonth() + monthsToPayoff);
        estimatedPayoffDate = payoffDate.toISOString().slice(0, 7);
      } else if (remainingAmount <= 0) {
        monthsToPayoff = 0;
        estimatedPayoffDate = "Estinto";
      }

      return {
        debtId: debt.id,
        debtLabel: debt.name,
        remainingAmount,
        monthlyPayment,
        estimatedPayoffDate,
        monthsToPayoff,
      };
    });
  };

  /**
   * Get overall financial freedom projection
   */
  const getFinancialFreedomProjection = (): {
    monthsToDebtFree: number | null;
    allGoalsCompletedIn: number | null;
  } => {
    const debtProjections = getDebtPayoffProjections();
    const goalProjections = getGoalProjections();

    const maxDebtMonths = debtProjections
      .filter((d) => d.monthsToPayoff !== null && d.monthsToPayoff > 0)
      .reduce((max, d) => Math.max(max, d.monthsToPayoff || 0), 0);

    const maxGoalMonths = goalProjections
      .filter((g) => g.monthsToCompletion !== null && g.monthsToCompletion > 0)
      .reduce((max, g) => Math.max(max, g.monthsToCompletion || 0), 0);

    return {
      monthsToDebtFree: maxDebtMonths > 0 ? maxDebtMonths : null,
      allGoalsCompletedIn: maxGoalMonths > 0 ? maxGoalMonths : null,
    };
  };

  return {
    // Calculations
    getAverageMonthlySavings,
    getSavingsVariance,

    // Projections
    getNetWorthProjection,
    getGoalProjections,
    getDebtPayoffProjections,
    getFinancialFreedomProjection,
  };
};
