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
  const { configuration, updateConfiguration, financials } = useFinance();
  const { t } = useTranslation();

  // 2. SELECT
  const incomeSources = configuration.incomeSources || [];
  const assets = configuration.assets || [];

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
  const saveIncomeSource = (incomeSource: IncomeSource) => {
    const existingIndex = incomeSources.findIndex(
      (s) => s.id === incomeSource.id
    );

    let updatedSources: IncomeSource[];
    if (existingIndex >= 0) {
      updatedSources = incomeSources.map((s) =>
        s.id === incomeSource.id ? incomeSource : s
      );
    } else {
      updatedSources = [...incomeSources, incomeSource];
    }

    updateConfiguration({ incomeSources: updatedSources });
  };

  /**
   * Delete an income source
   */
  const deleteIncomeSource = (id: string) => {
    const updatedSources = incomeSources.filter((s) => s.id !== id);
    updateConfiguration({ incomeSources: updatedSources });
  };

  /**
   * Mark an income source as received for the current month
   */
  const markAsReceived = (id: string, received: boolean = true) => {
    const updatedSources = incomeSources.map((s) =>
      s.id === id ? { ...s, isReceived: received } : s
    );
    updateConfiguration({ incomeSources: updatedSources });
  };

  /**
   * Reset all income sources to not received (for month reset)
   */
  const resetAllReceived = () => {
    const updatedSources = incomeSources.map((s) => ({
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
  };
};
