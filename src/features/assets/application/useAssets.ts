import { useFinance } from "@context/FinanceContext";
import { useTranslation } from "react-i18next";
import { AssetAccount, AssetType, AssetInterestConfig } from "../domain/types";
import {
  calculateMonthlyYield,
  calculateProjectedYearly,
} from "../domain/logic";

export const useAssets = () => {
  // 1. ACCESS
  const {
    configuration,
    financials,
    transactions,
    recordAssetTransaction,
    updateAssetRate, // Keep exposing distinct context actions if they are specific enough
    updateConfiguration,
  } = useFinance();
  const { t } = useTranslation();

  // 2. SELECT
  const assets = configuration.assets || [];
  const assetBalances = financials.assetBalances || {};

  // 3. COMPUTE
  const getAssetBalance = (assetId: string) => assetBalances[assetId] || 0;

  const calculateSmartStats = (asset: AssetAccount) => {
    const balance = getAssetBalance(asset.id);
    const interestRate = asset.interestConfig?.annualRate || 0;

    return {
      balance,
      monthlyYield: calculateMonthlyYield(balance, interestRate),
      projectedYear: calculateProjectedYearly(balance, interestRate),
    };
  };

  // 4. ACTIONS
  const handleTransaction = (
    assetId: string,
    amount: number,
    type: "DEPOSIT" | "WITHDRAW" | "SET",
    description: string
  ) => {
    recordAssetTransaction(assetId, amount, type, description);
  };

  const updateRate = (assetId: string, newRate: number) => {
    updateAssetRate(assetId, newRate);
  };

  const saveAsset = (asset: AssetAccount) => {
    const existingIndex = assets.findIndex((a) => a.id === asset.id);
    let updatedAssets: AssetAccount[];
    if (existingIndex >= 0) {
      updatedAssets = assets.map((a) => (a.id === asset.id ? asset : a));
    } else {
      updatedAssets = [...assets, asset];
      // If needed, initialize balance? usually handled via transactions or initial set
    }
    updateConfiguration({ assets: updatedAssets });
  };

  const deleteAsset = (assetId: string) => {
    const updatedAssets = assets.filter((a) => a.id !== assetId);
    updateConfiguration({ assets: updatedAssets });
    // Cleanup? usually balances stay in history, but active view removes them
  };

  return {
    // Data
    assets,
    transactions, // History

    // Selectors
    getAssetBalance,
    calculateSmartStats,

    // Actions
    recordTransaction: handleTransaction,
    updateRate,
    saveAsset,
    deleteAsset,
  };
};
