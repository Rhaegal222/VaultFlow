"use client";

import { useFinance } from "../../../context/FinanceContext";
import {
  DebtItem,
  DebtType,
  BnplProvider,
  InstallmentPlan,
} from "../domain/types";
import { generateId } from "../../../shared/utils";

export const useDebt = () => {
  const { configuration, updateConfiguration } = useFinance();
  const debts = configuration.debts || [];

  /**
   * Add a new debt item
   */
  const addDebt = (
    name: string,
    type: DebtType,
    totalAmount: number,
    provider?: BnplProvider,
    installmentPlan?: InstallmentPlan
  ) => {
    const newDebt: DebtItem = {
      id: generateId(),
      name,
      type,
      provider,
      totalAmount,
      remainingAmount: totalAmount, // Initial remaining is total
      installmentPlan,
    };

    updateConfiguration({
      debts: [...debts, newDebt],
    });
  };

  /**
   * Update debt progress (e.g. paying an installment)
   */
  const recordPayment = (debtId: string, amount: number) => {
    const updatedDebts = debts.map((d) => {
      if (d.id !== debtId) return d;

      const newRemaining = Math.max(0, d.remainingAmount - amount);
      let newPlan = d.installmentPlan;

      if (d.installmentPlan) {
        newPlan = {
          ...d.installmentPlan,
          paidInstallments: d.installmentPlan.paidInstallments + 1,
        };
      }

      return {
        ...d,
        remainingAmount: newRemaining,
        installmentPlan: newPlan,
      };
    });

    updateConfiguration({ debts: updatedDebts });
  };

  /**
   * Remove a debt (e.g. paid off or deleted)
   */
  const deleteDebt = (debtId: string) => {
    const updatedDebts = debts.filter((d) => d.id !== debtId);
    updateConfiguration({ debts: updatedDebts });
  };

  /**
   * Get total monthly commitment from all debts
   */
  const getTotalMonthlyDebtMetrics = () => {
    let monthlyTotal = 0;

    debts.forEach((d) => {
      // Logic: if it has an installment plan, add the amountPerInstallment
      if (d.installmentPlan && d.remainingAmount > 0) {
        monthlyTotal += d.installmentPlan.amountPerInstallment;
      }
      // For other loans without explicit plan text, we might need logic, but for BNPL it's clear
    });

    return monthlyTotal;
  };

  return {
    debts,
    addDebt,
    recordPayment,
    deleteDebt,
    getTotalMonthlyDebtMetrics,
  };
};
