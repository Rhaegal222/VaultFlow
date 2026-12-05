import { AssetAccount } from "./types";
import { AssetType } from "../../../core/domain/base";

/**
 * Calculates monthly yield based on annual interest rate
 */
export const calculateMonthlyYield = (
  balance: number,
  annualRate: number
): number => {
  const monthlyRate = annualRate / 12 / 100;
  return balance * monthlyRate;
};

/**
 * Calculates projected annual balance (simple projection)
 */
export const calculateProjectedYearly = (
  balance: number,
  annualRate: number
): number => {
  return balance * (1 + annualRate / 100);
};

/**
 * Helper to get icon configuration or color based on Asset Type
 * (Note: usually presentation logic, but mapping keys is domain)
 */
export const getAssetTypeStyle = (type: string) => {
  // mapping is presentation concern, keeping it out of strict domain logic
};

export interface CryptoValuation {
  currentValue: number | null; // null when we have no live price yet
  gainLoss: number | null;
  gainLossPct: number | null;
}

/**
 * Computes current value and unrealized gain/loss for a crypto holding
 * given its quantity/cost basis and a live unit price (EUR). Returns nulls
 * when the price is unknown so the UI can show "price unavailable" instead
 * of a misleading 0.
 */
export const calculateCryptoValuation = (
  quantity: number,
  costBasis: number,
  currentUnitPrice: number | null
): CryptoValuation => {
  if (currentUnitPrice === null || Number.isNaN(currentUnitPrice)) {
    return { currentValue: null, gainLoss: null, gainLossPct: null };
  }

  const currentValue = quantity * currentUnitPrice;
  const gainLoss = currentValue - costBasis;
  const gainLossPct = costBasis > 0 ? (gainLoss / costBasis) * 100 : null;

  return { currentValue, gainLoss, gainLossPct };
};
