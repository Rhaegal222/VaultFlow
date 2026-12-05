"use client";

import { useFinance } from "@context/FinanceContext";
import { useTranslation } from "react-i18next";
import { AssetAccount, AssetInterestConfig } from "../domain/types";
import { AssetType } from "../../../core/domain/base";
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
    updateAssetRate,
    updateConfiguration,
  } = useFinance();
  const { t } = useTranslation();

  // 2. SELECT
  const assets = configuration.assets || [];
  const assetBalances = financials.assetBalances || {};

  // 3. COMPUTE
  const getAssetBalance = (assetId: string) => assetBalances[assetId] || 0;

  const getAssetById = (assetId: string) =>
    assets.find((a) => a.id === assetId);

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

  /**
   * Generic transaction handler (for direct use)
   */
  const handleTransaction = (
    assetId: string,
    amount: number,
    type: "DEPOSIT" | "WITHDRAW" | "SET",
    description: string,
    date?: string,
    categoryId?: string
  ) => {
    recordAssetTransaction(
      assetId,
      amount,
      type,
      description,
      undefined,
      date,
      categoryId
    );
  };

  /**
   * Transfer between two assets
   * Used by Strategy module for transfer steps
   */
  const handleTransfer = (
    sourceAssetId: string,
    targetAssetId: string,
    amount: number,
    description: string
  ) => {
    if (amount <= 0) return;
    recordAssetTransaction(
      sourceAssetId,
      amount,
      "TRANSFER",
      description,
      targetAssetId
    );
  };

  /**
   * Deposit to an asset (e.g., income received)
   */
  const handleDeposit = (
    assetId: string,
    amount: number,
    description: string
  ) => {
    if (amount <= 0) return;
    recordAssetTransaction(assetId, amount, "DEPOSIT", description);
  };

  /**
   * Withdraw from an asset
   */
  const handleWithdraw = (
    assetId: string,
    amount: number,
    description: string
  ) => {
    if (amount <= 0) return;
    recordAssetTransaction(assetId, amount, "WITHDRAW", description);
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
    }
    updateConfiguration({ assets: updatedAssets });
  };

  const deleteAsset = (assetId: string) => {
    const updatedAssets = assets.filter((a) => a.id !== assetId);
    updateConfiguration({ assets: updatedAssets });
  };

  return {
    // Data
    assets,
    transactions,

    // Selectors
    getAssetBalance,
    getAssetById,
    calculateSmartStats,

    // Actions - Used by this module and exposed for other modules
    recordTransaction: handleTransaction,
    transfer: handleTransfer,
    deposit: handleDeposit,
    withdraw: handleWithdraw,
    updateRate,
    saveAsset,
    deleteAsset,
  };
};
