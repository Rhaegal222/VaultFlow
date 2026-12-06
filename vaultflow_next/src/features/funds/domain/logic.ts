import { SinkingFund } from "./types";

/**
 * Calculates the total monthly allocation for a fund based on its items
 */
export const calculateFundTotalAllocation = (fund: SinkingFund): number => {
  if (!fund.items) return 0;
  return fund.items.reduce((acc, i) => acc + (i.monthlyAllocation || 0), 0);
};

export interface AllocationStatus {
  canAllocate: boolean;
  nextAllocMonthStr: string;
  isUpToDate: boolean;
}

/**
 * Determines if a fund can accept a new allocation based on last allocation date
 */
export const checkAllocationStatus = (
  fund: SinkingFund,
  currentRealMonthStr: string = new Date().toISOString().slice(0, 7) // YYYY-MM
): AllocationStatus => {
  if (!fund.lastAllocated) {
    return {
      canAllocate: true,
      nextAllocMonthStr: currentRealMonthStr,
      isUpToDate: false,
    };
  }

  const [year, month] = fund.lastAllocated.split("-").map(Number);
  // Next allocation is 1st of next month
  const nextDate = new Date(year, month, 1); // Month is 0-indexed in Date, but split gives 1-12?
  // Wait, Date(year, monthIndex) where monthIndex is 0-11.
  // stored string is YYYY-MM (e.g. 2025-01).
  // split gives [2025, 1].
  // Date(2025, 1, 1) is Feb 1st 2025 (monthIndex 1).
  // So adding 1 to month index effectively moves to next month.
  // Correct.

  const nextY = nextDate.getFullYear();
  const nextM = nextDate.getMonth() + 1;
  const nextAllocMonthStr = `${nextY}-${String(nextM).padStart(2, "0")}`;

  if (nextAllocMonthStr <= currentRealMonthStr) {
    return {
      canAllocate: true,
      nextAllocMonthStr,
      isUpToDate: false,
    };
  }

  return {
    canAllocate: false,
    nextAllocMonthStr,
    isUpToDate: true,
  };
};
