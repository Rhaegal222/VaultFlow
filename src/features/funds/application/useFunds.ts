import { useFinance } from "@context/FinanceContext";
import { useTranslation } from "react-i18next";
import { formatCurrency } from "../../../shared/utils";
import { SinkingFund } from "../domain/types";
import {
  checkAllocationStatus,
  calculateFundTotalAllocation,
} from "../domain/logic";

export const useFunds = () => {
  // 1. GLOBAL STORE ACCESS
  const {
    activeYear,
    viewMonth,
    configuration,
    financials,
    recordAssetTransaction,
    addNotification,
    updateFinancials,
    updateConfiguration,
  } = useFinance();
  const { t, i18n } = useTranslation();

  // 2. SELECT (Slice)
  const funds = configuration.sinkingFunds || [];
  const fundBalances = financials.fundBalances || {};

  // 3. COMPUTE (Domain Logic)
  const getFundBalance = (fundId: string) => fundBalances[fundId] || 0;

  const getFundStatus = (fund: SinkingFund) => {
    // Allocation check depends on "Current Real Time" vs "Last Allocated Meta"
    // Ideally we might want to check against 'viewMonth' if we want to see history,
    // but allocation is typically a "now" action.
    // For now, we stick to existing logic which uses current date.
    const today = new Date();
    const currentRealMonthStr = `${today.getFullYear()}-${String(
      today.getMonth() + 1
    ).padStart(2, "0")}`;
    return checkAllocationStatus(fund, currentRealMonthStr);
  };

  // 4. ACTIONS (Encapsulated)

  const handleAllocate = (
    fund: SinkingFund,
    amount: number,
    nextAllocMonthStr: string
  ) => {
    // Logic to find source account
    const sourceAccountId =
      configuration.assets.find((a) => a.type === "LIQUIDITY")?.id ||
      configuration.assets[0]?.id;

    if (sourceAccountId && amount > 0) {
      // Create transaction for the allocation
      recordAssetTransaction(
        sourceAccountId,
        amount,
        "TRANSFER",
        `${t("funds.allocate_monthly", "Allocazione")}: ${fund.name}`,
        fund.linkedAssetId
      );

      // Update Fund Balance
      const currentBal = fundBalances[fund.id] || 0;
      const newBalance = Math.round((currentBal + amount) * 100) / 100;
      updateFinancials({
        fundBalances: { ...fundBalances, [fund.id]: newBalance },
      });

      // Update Fund Metadata (lastAllocated)
      const updatedFunds = funds.map((f) =>
        f.id === fund.id ? { ...f, lastAllocated: nextAllocMonthStr } : f
      );
      updateConfiguration({ sinkingFunds: updatedFunds });

      addNotification(
        "MILESTONE",
        t("funds.allocation", "Allocazione"),
        `${fund.name}: +${formatCurrency(amount, i18n.language)}`
      );
    }
  };

  const updateFund = (fund: SinkingFund) => {
    const existingIndex = funds.findIndex((f) => f.id === fund.id);
    let updatedFunds: SinkingFund[];

    if (existingIndex >= 0) {
      updatedFunds = funds.map((f) => (f.id === fund.id ? fund : f));
    } else {
      // New Fund
      updatedFunds = [...funds, fund];
      // Initialize balance if provided
      if (fund.currentBalance) {
        updateFinancials({
          fundBalances: {
            ...fundBalances,
            [fund.id]: fund.currentBalance,
          },
        });
      }
    }
    updateConfiguration({ sinkingFunds: updatedFunds });
  };

  const deleteFund = (fundId: string) => {
    const updatedFunds = funds.filter((f) => f.id !== fundId);
    updateConfiguration({ sinkingFunds: updatedFunds });

    // Cleanup balance
    const { [fundId]: removed, ...remainingBalances } = fundBalances;
    updateFinancials({ fundBalances: remainingBalances });
  };

  return {
    // State
    funds,
    fundBalances, // Exposed if needed, but getFundBalance is preferred
    viewMonth, // Exposed for awareness

    // Selectors/Computeds
    getFundBalance,
    getFundStatus,
    calculateFundTotalAllocation,

    // Actions
    allocateMonthly: handleAllocate,
    saveFund: updateFund,
    deleteFund,
  };
};
