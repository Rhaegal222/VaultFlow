// Shared Utility Functions
// Pure functions used across multiple features

import { Frequency, AppConfiguration } from "../types";

/**
 * Unified privacy mask string used across all modules
 */
export const PRIVACY_MASK = "******";

/**
 * Universal recurrence normalization to monthly amounts
 */
export const normalizeToMonthly = (
  amount: number,
  frequency: Frequency
): number => {
  if (!amount) return 0;
  switch (frequency) {
    case "WEEKLY":
      return (amount * 52) / 12;
    case "BIWEEKLY":
      return (amount * 26) / 12;
    case "MONTHLY":
      return amount;
    case "QUARTERLY":
      return amount / 3;
    case "BIANNUAL":
      return amount / 6;
    case "ANNUAL":
      return amount / 12;
    case "BIENNIAL":
      return amount / 24;
    default:
      return amount;
  }
};

/**
 * Format currency with Euro symbol (always uses Italian format: 1.234,56 €)
 * The locale parameter is kept for API compatibility but format is consistent
 * @param isHidden If true, masks the value for privacy mode
 */
export const formatCurrency = (
  amount: number,
  _locale = "it-IT", // Unused, kept for compatibility
  currency = "EUR",
  isHidden = false
): string => {
  if (isHidden) return PRIVACY_MASK;
  // Always use Italian format for consistency: 1.234,56 €
  return new Intl.NumberFormat("it-IT", {
    style: "currency",
    currency,
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(amount);
};

/**
 * Generate unique ID
 */
export const generateId = (): string => {
  return `${Date.now()}-${Math.random().toString(36).substr(2, 9)}`;
};

/**
 * Sum of all configured sinking funds (using normalized monthlyAllocation)
 */
export const calculateTotalSinkingFunds = (
  config: AppConfiguration
): number => {
  if (!config.sinkingFunds) return 0;
  return config.sinkingFunds.reduce((total, fund) => {
    const itemsSum = fund.items
      ? fund.items.reduce((s, i) => s + (i.monthlyAllocation || 0), 0)
      : 0;
    return total + itemsSum;
  }, 0);
};

/**
 * Dynamic Subscription Calculation (Universal Normalization)
 */
export const calculateTotalSubscriptions = (
  config: AppConfiguration
): number => {
  if (!config.profile.lifestyle.subscriptions) return 0;
  return config.profile.lifestyle.subscriptions.reduce((sum, sub) => {
    return sum + normalizeToMonthly(sub.cost, sub.frequency);
  }, 0);
};

/**
 * Garage Impact Calculation
 */
export const calculateTotalVehicles = (config: AppConfiguration): number => {
  if (!config.profile.vehicles) return 0;
  return config.profile.vehicles.reduce((sum, v) => {
    const taxMonthly = normalizeToMonthly(v.costs.tax || 0, "ANNUAL");
    const insuranceMonthly = normalizeToMonthly(
      v.costs.insurance || 0,
      v.costs.insuranceFreq || "ANNUAL"
    );
    const inspectionMonthly = normalizeToMonthly(
      v.costs.inspection || 0,
      "BIENNIAL"
    );
    const maintenanceMonthly = normalizeToMonthly(
      v.costs.maintenance || 0,
      v.costs.maintenanceFreq || "ANNUAL"
    );

    return (
      sum +
      taxMonthly +
      insuranceMonthly +
      inspectionMonthly +
      maintenanceMonthly
    );
  }, 0);
};

/**
 * ClassName Utility
 */
export function cn(...classes: (string | undefined | null | false)[]) {
  return classes.filter(Boolean).join(" ");
}
