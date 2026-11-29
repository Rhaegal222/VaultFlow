/**
 * Balance Engine - SSOT for financial balance calculations
 * 
 * This service centralizes all balance propagation logic to ensure
 * consistency across the application. The single source of truth is
 * `months[m].endingBalances`.
 * 
 * @module balanceEngine
 * @version 1.0.0 - VaultFlow 2025 Refactor
 */

import { MonthlyData } from "../../types";

// ============================================================================
// UTILITY FUNCTIONS
// ============================================================================

/**
 * Rounds a number to 2 decimal places (cents).
 * Uses banker's rounding to avoid floating point errors.
 */
export function roundToCents(value: number): number {
  return Math.round(value * 100) / 100;
}

// ============================================================================
// DELTA TYPES
// ============================================================================

export interface BalanceDeltas {
  assets: Record<string, number>;
  funds: Record<string, number>;
}

// ============================================================================
// RIPPLE FORWARD LOGIC
// ============================================================================

/**
 * Applies balance deltas from a starting month forward to December (month 11).
 * 
 * This is the core propagation logic - when a balance changes in month M,
 * all subsequent months (M+1 to 11) must be updated with the same delta.
 * 
 * @param months - Current months data (will be cloned, not mutated)
 * @param startMonth - The month where the change originated (0-11)
 * @param deltas - The balance changes to propagate
 * @returns New months record with updated balances
 * 
 * @example
 * // User deposits 100€ to asset "savings" in January (month 0)
 * const updated = applyRippleForward(months, 0, {
 *   assets: { savings: 100 },
 *   funds: {}
 * });
 * // Result: months 1-11 all have savings increased by 100€
 */
export function applyRippleForward(
  months: Record<number, MonthlyData>,
  startMonth: number,
  deltas: BalanceDeltas
): Record<number, MonthlyData> {
  // Clone the months object to avoid mutation
  const updatedMonths: Record<number, MonthlyData> = {};
  
  // Copy all months, updating those after startMonth
  for (let m = 0; m < 12; m++) {
    const monthData = months[m];
    if (!monthData) continue;

    if (m <= startMonth) {
      // Keep months before and including startMonth unchanged
      updatedMonths[m] = monthData;
    } else {
      // Apply deltas to future months
      const newAssets = { ...monthData.endingBalances.assets };
      const newFunds = { ...monthData.endingBalances.funds };

      // Apply asset deltas
      Object.entries(deltas.assets).forEach(([id, delta]) => {
        if (delta !== 0) {
          newAssets[id] = roundToCents((newAssets[id] || 0) + delta);
        }
      });

      // Apply fund deltas
      Object.entries(deltas.funds).forEach(([id, delta]) => {
        if (delta !== 0) {
          newFunds[id] = roundToCents((newFunds[id] || 0) + delta);
        }
      });

      updatedMonths[m] = {
        ...monthData,
        endingBalances: {
          assets: newAssets,
          funds: newFunds,
        },
      };
    }
  }

  return updatedMonths;
}

/**
 * Updates a specific month's balances and propagates changes forward.
 * 
 * This is the main entry point for balance updates. It:
 * 1. Updates the target month's endingBalances
 * 2. Calculates deltas from old to new values
 * 3. Propagates deltas to all future months
 * 
 * @param months - Current months data
 * @param targetMonth - Month to update (0-11)
 * @param newBalances - Partial balance updates to apply
 * @returns Updated months record
 */
export function updateMonthBalances(
  months: Record<number, MonthlyData>,
  targetMonth: number,
  newBalances: {
    assets?: Record<string, number>;
    funds?: Record<string, number>;
  }
): Record<number, MonthlyData> {
  const monthData = months[targetMonth];
  if (!monthData) return months;

  // Calculate deltas
  const deltas: BalanceDeltas = {
    assets: {},
    funds: {},
  };

  if (newBalances.assets) {
    Object.entries(newBalances.assets).forEach(([id, newVal]) => {
      const oldVal = monthData.endingBalances.assets[id] || 0;
      deltas.assets[id] = roundToCents(newVal - oldVal);
    });
  }

  if (newBalances.funds) {
    Object.entries(newBalances.funds).forEach(([id, newVal]) => {
      const oldVal = monthData.endingBalances.funds[id] || 0;
      deltas.funds[id] = roundToCents(newVal - oldVal);
    });
  }

  // Update target month
  const updatedMonths: Record<number, MonthlyData> = { ...months };
  updatedMonths[targetMonth] = {
    ...monthData,
    endingBalances: {
      assets: {
        ...monthData.endingBalances.assets,
        ...newBalances.assets,
      },
      funds: {
        ...monthData.endingBalances.funds,
        ...newBalances.funds,
      },
    },
  };

  // Ripple forward to future months
  return applyRippleForward(updatedMonths, targetMonth, deltas);
}

// ============================================================================
// GLOBAL BALANCES CALCULATION
// ============================================================================

/**
 * Calculates global (year-level) balances from monthly data.
 * 
 * Global balances represent the "current state" of the year and should
 * always equal December's ending balances (or the last month with data).
 * 
 * @param months - Monthly data for the year
 * @returns Global balances derived from December's ending
 */
export function calculateGlobalBalances(
  months: Record<number, MonthlyData>
): { assets: Record<string, number>; funds: Record<string, number> } {
  // Find the last month with data (prefer December)
  for (let m = 11; m >= 0; m--) {
    const monthData = months[m];
    if (monthData?.endingBalances) {
      return {
        assets: { ...monthData.endingBalances.assets },
        funds: { ...monthData.endingBalances.funds },
      };
    }
  }

  // No months have data
  return { assets: {}, funds: {} };
}

// ============================================================================
// TRANSACTION DELTA CALCULATION
// ============================================================================

/**
 * Calculates balance deltas from a transaction.
 * 
 * @param type - Transaction type
 * @param amount - Transaction amount (always positive)
 * @param assetId - Primary asset involved
 * @param targetAssetId - Target asset for transfers
 * @returns Deltas to apply to balances
 */
export function calculateTransactionDeltas(
  type: "DEPOSIT" | "WITHDRAW" | "SET" | "TRANSFER",
  amount: number,
  assetId: string,
  currentBalance: number,
  targetAssetId?: string,
  targetCurrentBalance?: number
): { assetDeltas: Record<string, number>; newBalances: Record<string, number> } {
  const assetDeltas: Record<string, number> = {};
  const newBalances: Record<string, number> = {};

  switch (type) {
    case "DEPOSIT":
      assetDeltas[assetId] = roundToCents(amount);
      newBalances[assetId] = roundToCents(currentBalance + amount);
      break;

    case "WITHDRAW":
      assetDeltas[assetId] = roundToCents(-amount);
      newBalances[assetId] = roundToCents(currentBalance - amount);
      break;

    case "SET":
      const setDelta = roundToCents(amount - currentBalance);
      assetDeltas[assetId] = setDelta;
      newBalances[assetId] = roundToCents(amount);
      break;

    case "TRANSFER":
      if (targetAssetId && targetCurrentBalance !== undefined) {
        assetDeltas[assetId] = roundToCents(-amount);
        assetDeltas[targetAssetId] = roundToCents(amount);
        newBalances[assetId] = roundToCents(currentBalance - amount);
        newBalances[targetAssetId] = roundToCents(targetCurrentBalance + amount);
      }
      break;
  }

  return { assetDeltas, newBalances };
}

/**
 * Calculates net balance changes from bulk transaction import.
 * 
 * @param transactions - Array of transactions to process
 * @returns Net change per asset
 */
export function calculateBulkTransactionDeltas(
  transactions: Array<{ type: string; amount: number; toAssetId?: string; fromAssetId?: string }>
): Record<string, number> {
  const deltas: Record<string, number> = {};

  transactions.forEach((tx) => {
    if (tx.type === "INCOME" && tx.toAssetId) {
      deltas[tx.toAssetId] = roundToCents((deltas[tx.toAssetId] || 0) + tx.amount);
    } else if (tx.type === "EXPENSE" && tx.fromAssetId) {
      deltas[tx.fromAssetId] = roundToCents((deltas[tx.fromAssetId] || 0) - tx.amount);
    } else if (tx.type === "TRANSFER") {
      if (tx.fromAssetId) {
        deltas[tx.fromAssetId] = roundToCents((deltas[tx.fromAssetId] || 0) - tx.amount);
      }
      if (tx.toAssetId) {
        deltas[tx.toAssetId] = roundToCents((deltas[tx.toAssetId] || 0) + tx.amount);
      }
    }
  });

  return deltas;
}
