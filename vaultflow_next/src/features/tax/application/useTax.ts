"use client";

import { useFinance } from "../../../context/FinanceContext";
import {
  TaxDeadline,
  DeductibleItem,
  ITALIAN_TAX_BRACKETS,
} from "../domain/types";
import { generateId } from "../../../shared/utils";

export const useTax = () => {
  const { configuration, updateConfiguration } = useFinance();

  // We'll store tax data in a new field (we'll add to AppConfiguration)
  // For now, use local state pattern with configuration extension
  const taxDeadlines: TaxDeadline[] = (configuration as any).taxDeadlines || [];
  const deductibles: DeductibleItem[] =
    (configuration as any).deductibles || [];

  // Estimate IRPEF based on gross income
  const estimateTax = (
    grossIncome: number
  ): { tax: number; effectiveRate: number } => {
    if (grossIncome <= 0) return { tax: 0, effectiveRate: 0 };

    let tax = 0;

    for (const bracket of ITALIAN_TAX_BRACKETS) {
      if (grossIncome > bracket.minIncome) {
        const taxableInBracket = bracket.maxIncome
          ? Math.min(grossIncome, bracket.maxIncome) - bracket.minIncome
          : grossIncome - bracket.minIncome;

        if (taxableInBracket > 0) {
          tax += taxableInBracket * bracket.rate;
        }
      }
    }

    // Apply deductions (simplified - 19% of deductibles)
    const totalDeductions = deductibles.reduce((sum, d) => sum + d.amount, 0);
    const deductibleCredit = totalDeductions * 0.19;
    tax = Math.max(0, tax - deductibleCredit);

    const effectiveRate = grossIncome > 0 ? (tax / grossIncome) * 100 : 0;

    return {
      tax: Math.round(tax),
      effectiveRate: Math.round(effectiveRate * 10) / 10,
    };
  };

  // Get upcoming deadlines
  const getUpcomingDeadlines = (): TaxDeadline[] => {
    const now = new Date();
    return taxDeadlines
      .filter((d) => !d.isPaid && new Date(d.date) >= now)
      .sort((a, b) => new Date(a.date).getTime() - new Date(b.date).getTime());
  };

  // Add deadline
  const addDeadline = (deadline: Omit<TaxDeadline, "id">) => {
    const newDeadline: TaxDeadline = { ...deadline, id: generateId() };
    updateConfiguration({
      taxDeadlines: [...taxDeadlines, newDeadline],
    } as any);
  };

  // Mark deadline as paid
  const markDeadlinePaid = (id: string) => {
    const updated = taxDeadlines.map((d) =>
      d.id === id ? { ...d, isPaid: true } : d
    );
    updateConfiguration({ taxDeadlines: updated } as any);
  };

  // Add deductible item
  const addDeductible = (item: Omit<DeductibleItem, "id">) => {
    const newItem: DeductibleItem = { ...item, id: generateId() };
    updateConfiguration({
      deductibles: [...deductibles, newItem],
    } as any);
  };

  // Delete deductible
  const deleteDeductible = (id: string) => {
    const updated = deductibles.filter((d) => d.id !== id);
    updateConfiguration({ deductibles: updated } as any);
  };

  // Get total income for estimation
  const getAnnualGrossIncome = (): number => {
    return configuration.incomeSources.reduce(
      (sum, src) => sum + src.expectedAmount * 12,
      0
    );
  };

  return {
    taxDeadlines,
    deductibles,
    estimateTax,
    getUpcomingDeadlines,
    addDeadline,
    markDeadlinePaid,
    addDeductible,
    deleteDeductible,
    getAnnualGrossIncome,
  };
};
