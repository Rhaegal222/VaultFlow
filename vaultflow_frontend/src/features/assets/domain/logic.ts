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
