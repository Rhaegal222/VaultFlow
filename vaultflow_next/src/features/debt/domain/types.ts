import { Frequency } from "../../../core/domain/base";

export type DebtType = "LOAN" | "BNPL" | "MORTGAGE" | "CREDIT_CARD" | "PRIVATE";

export type BnplProvider = "PAYPAL" | "KLARNA" | "SCALAPAY" | "OTHER";

export interface InstallmentPlan {
  totalInstallments: number; // e.g. 3 for PayPal
  paidInstallments: number; // e.g. 1
  amountPerInstallment: number;
  frequency: Frequency; // Usually MONTHLY
  startDate: string; // ISO Date
  nextPaymentDate: string; // ISO Date
}

export interface DebtItem {
  id: string;
  name: string;
  type: DebtType;
  provider?: BnplProvider; // Only for BNPL
  totalAmount: number; // Original Amount
  remainingAmount: number;
  apr?: number; // Interest rate, optional
  installmentPlan?: InstallmentPlan;
  notes?: string;
}
