export interface TaxBracket {
  minIncome: number;
  maxIncome: number | null; // null = no upper limit
  rate: number; // e.g. 0.23 for 23%
  baseTax?: number; // cumulative tax from lower brackets
}

export interface TaxDeadline {
  id: string;
  name: string;
  date: string; // ISO date
  type: "IMU" | "TARI" | "IRPEF" | "IVA" | "OTHER";
  isPaid: boolean;
  amount?: number;
}

export interface DeductibleItem {
  id: string;
  transactionId?: string;
  description: string;
  amount: number;
  category: string; // e.g. "medical", "education", "donations"
  date: string;
}

// Italian IRPEF brackets 2024
export const ITALIAN_TAX_BRACKETS: TaxBracket[] = [
  { minIncome: 0, maxIncome: 28000, rate: 0.23, baseTax: 0 },
  { minIncome: 28000, maxIncome: 50000, rate: 0.35, baseTax: 6440 },
  { minIncome: 50000, maxIncome: null, rate: 0.43, baseTax: 14140 },
];
