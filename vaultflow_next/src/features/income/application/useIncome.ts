"use client";

/**
 * Income Application Hook
 * Clean Architecture: Application Layer
 *
 * Encapsulates all income-related operations for use by presentation components.
 */

import { useFinance } from "@context/FinanceContext";
import { useTranslation } from "react-i18next";
import { IncomeSource, Frequency } from "../../../shared/types";

export const useIncome = () => {
  // 1. ACCESS GLOBAL STORE
  const {
    configuration,
    updateConfiguration,
    financials,
    retroactiveIncomeSync,
    activeYear,
    viewMonth,
  } = useFinance();
  const { t } = useTranslation();

  // 2. SELECT
  const allIncomeSources = configuration.incomeSources || [];
  const assets = configuration.assets || [];

  const incomeSources = allIncomeSources.filter((s) => {
    // Shifted Payment Logic: Income received in Month M corresponds to work in Month M-1.
    // Calculate "Effective Work Month" (View Month - 1)
    const effectiveDate = new Date(activeYear, viewMonth - 1, 1);
    const effYear = effectiveDate.getFullYear();
    const effMonth = effectiveDate.getMonth() + 1;
    const effDateStr = `${effYear}-${String(effMonth).padStart(2, "0")}-01`;

    // Start Date Check (Compare against Effective Work Month)
    if (s.startDate && effDateStr < s.startDate.slice(0, 7) + "-01")
      return false;

    // End Date Check
    // If worked until June 30, Effective Month June is valid.
    // If View July -> Eff June -> Valid.
    // If View Aug -> Eff July -> Invalid (July > June).
    if (s.endDate && effDateStr > s.endDate) return false;

    return true;
  });

  // 3. COMPUTE

  /**
   * Helper: Calculate income for a specific month index (0-11)
   */
  const calculateMonthIncome = (monthIndex: number): number => {
    const monthKey = `${activeYear}-${String(monthIndex + 1).padStart(2, "0")}`;

    // Logic: Income received in Month M corresponds to work in Month M-1
    // So for Validity Check of Month M, we check Work Month M-1
    const effectiveDate = new Date(activeYear, monthIndex - 1, 1);
    const effYear = effectiveDate.getFullYear();
    const effMonth = effectiveDate.getMonth() + 1;
    const effDateStr = `${effYear}-${String(effMonth).padStart(2, "0")}-01`;

    let total = 0;

    allIncomeSources.forEach((s) => {
      // 1. Validity Check (Shifted)
      if (s.startDate && effDateStr < s.startDate.slice(0, 7) + "-01") return;
      if (s.endDate && effDateStr > s.endDate) return;

      // 2. Real vs Expected
      const realAmount = s.monthlyAmounts?.[monthKey];

      if (realAmount !== undefined && realAmount > 0) {
        total += realAmount;
      } else {
        // Forecast
        total += s.expectedAmount;

        // 3. Bonus Months (Only if forecasting)
        // 13th Month (December = 11)
        if (monthIndex === 11 && s.hasThirteenthMonth) {
          total += s.expectedAmount;
        }
        // 14th Month (June = 5)
        if (monthIndex === 5 && s.hasFourteenthMonth) {
          total += s.expectedAmount;
        }
      }
    });

    return total;
  };

  /**
   * Get total expected/real monthly income for current view
   */
  const getTotalMonthlyIncome = (): number => {
    return calculateMonthIncome(viewMonth);
  };

  /**
   * Get total annual income (Sum of 12 months)
   */
  const getAnnualIncome = (): number => {
    let annualTotal = 0;
    for (let i = 0; i < 12; i++) {
      annualTotal += calculateMonthIncome(i);
    }
    return annualTotal;
  };

  /**
   * Find an income source by ID
   */
  const getIncomeSourceById = (id: string): IncomeSource | undefined => {
    return incomeSources.find((s) => s.id === id);
  };

  /**
   * Get the asset where income is deposited
   */
  const getDepositAsset = (incomeSourceId: string) => {
    const source = getIncomeSourceById(incomeSourceId);
    if (!source?.depositAssetId) return undefined;
    return assets.find((a) => a.id === source.depositAssetId);
  };

  // 4. ACTIONS

  /**
   * Save (create or update) an income source
   */
  /**
   * Save (create or update) an income source
   */
  const saveIncomeSource = (incomeSource: IncomeSource) => {
    const existingIndex = allIncomeSources.findIndex(
      (s) => s.id === incomeSource.id
    );

    let updatedSources: IncomeSource[];
    if (existingIndex >= 0) {
      updatedSources = allIncomeSources.map((s) =>
        s.id === incomeSource.id ? incomeSource : s
      );
    } else {
      updatedSources = [...allIncomeSources, incomeSource];
    }

    updateConfiguration({ incomeSources: updatedSources });
  };

  /**
   * Delete an income source
   */
  const deleteIncomeSource = (id: string) => {
    const updatedSources = allIncomeSources.filter((s) => s.id !== id);
    updateConfiguration({ incomeSources: updatedSources });
  };

  /**
   * Mark an income source as received for the current month
   */
  const markAsReceived = (id: string, received: boolean = true) => {
    const updatedSources = allIncomeSources.map((s) =>
      s.id === id ? { ...s, isReceived: received } : s
    );
    updateConfiguration({ incomeSources: updatedSources });
  };

  /**
   * Reset all income sources to not received (for month reset)
   */
  const resetAllReceived = () => {
    const updatedSources = allIncomeSources.map((s) => ({
      ...s,
      isReceived: false,
    }));
    updateConfiguration({ incomeSources: updatedSources });
  };

  return {
    // Data
    incomeSources,
    assets, // Exposed for deposit asset selection

    // Selectors
    getTotalMonthlyIncome,
    getAnnualIncome,
    getIncomeSourceById,
    getDepositAsset,

    // Actions
    saveIncomeSource,
    deleteIncomeSource,
    markAsReceived,
    resetAllReceived,
    retroactiveIncomeSync,
  };
};
