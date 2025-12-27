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

  // Filter Active Sources based on View Month
  const currentMonthDate = new Date(activeYear, viewMonth, 15)
    .toISOString()
    .slice(0, 10); // Use 15th to be safe for timezone issues? No, ISO slice 0-10 on local date might be off.
  // Better construction:
  const viewDateStr = `${activeYear}-${String(viewMonth + 1).padStart(
    2,
    "0"
  )}-01`;

  const incomeSources = allIncomeSources.filter((s) => {
    if (s.startDate && viewDateStr < s.startDate.slice(0, 7) + "-01")
      return false;
    // Check end date: if view month is after end date
    if (s.endDate && viewDateStr > s.endDate) return false;

    // Improvement: Compare YYYY-MM
    // Source Start: 2025-07-01. View: 2025-01-01.
    // 2025-01-01 < 2025-07-01. Correct.

    // Source End: 2025-06-30. View: 2025-07-01.
    // 2025-07-01 > 2025-06-30. Correct.

    return true;
  });

  // 3. COMPUTE

  /**
   * Get total expected monthly income from standard sources
   */
  const getTotalMonthlyIncome = (): number => {
    return incomeSources
      .filter((s) => s.isStandard)
      .reduce((sum, s) => sum + s.expectedAmount, 0);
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
