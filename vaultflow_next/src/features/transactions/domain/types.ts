import { Frequency } from "../../../core/domain/base";

/**
 * Transaction Types for VaultFlow
 * Supports manual entry and bank import
 */

export type TransactionType = "INCOME" | "EXPENSE" | "TRANSFER" | "SET";

export type ImportSource = "MANUAL" | "CSV" | "OFX";

export interface Transaction {
  id: string;
  date: string; // ISO date YYYY-MM-DD (Data Contabile)
  valueDate?: string; // ISO date YYYY-MM-DD (Data Valuta - when transaction actually happened)
  amount: number; // Always positive, type determines direction
  type: TransactionType;
  description: string;
  categoryId?: string;
  /** Legacy free-text category label still written/read by FinanceContext and stored in older .vaultflow files. */
  category?: string;
  fromAssetId?: string; // Source account (for EXPENSE/TRANSFER)
  toAssetId?: string; // Destination (for INCOME/TRANSFER)
  isReconciled: boolean; // Matched with bank statement
  importSource: ImportSource;
  importRef?: string; // Original bank reference/ID
  notes?: string;
}

export interface TransactionCategory {
  id: string;
  name: string;
  icon: string;
  color: string;
  type: TransactionType | "ANY";
  keywords?: string[]; // Auto-categorization patterns
}

/**
 * Bank Profile for CSV Import
 * Defines how to parse a specific bank's export format
 */
export interface BankProfile {
  id: string;
  name: string;
  country: string;
  logo?: string;
  csvConfig: CsvParserConfig;
}

export interface CsvParserConfig {
  encoding: "utf-8" | "iso-8859-1" | "windows-1252";
  delimiter: "," | ";" | "\t";
  dateFormat: string; // e.g. "DD/MM/YYYY" or "YYYY-MM-DD"
  decimalSeparator: "." | ",";
  hasHeader: boolean;
  skipRows?: number; // Skip N rows before header
  columns: CsvColumnMapping;
}

export interface CsvColumnMapping {
  date: number | string; // Column index or header name (Data Contabile)
  valueDate?: number | string; // Data Valuta - when transaction actually occurred
  description: number | string;
  amount?: number | string; // Single amount column (optional if debit/credit used)
  // OR separate columns for debit/credit
  debit?: number | string;
  credit?: number | string;
  balance?: number | string; // Optional running balance
  reference?: number | string; // Bank reference ID
  category?: number | string; // If bank provides category
}

/**
 * Import session tracking
 */
export interface ImportSession {
  id: string;
  bankProfileId: string;
  assetId: string; // Target asset account
  filename: string;
  importedAt: string;
  transactionCount: number;
  duplicatesSkipped: number;
}

/**
 * Default transaction categories
 */
export const DEFAULT_CATEGORIES: TransactionCategory[] = [
  // Expenses
  {
    id: "food",
    name: "Alimentari",
    icon: "🛒",
    color: "#10b981",
    type: "EXPENSE",
    keywords: [
      "supermercato",
      "conad",
      "lidl",
      "eurospin",
      "esselunga",
      "coop",
    ],
  },
  {
    id: "restaurant",
    name: "Ristoranti",
    icon: "🍽️",
    color: "#f59e0b",
    type: "EXPENSE",
    keywords: ["ristorante", "pizzeria", "bar", "mcdonald", "burger"],
  },
  {
    id: "transport",
    name: "Trasporti",
    icon: "🚗",
    color: "#3b82f6",
    type: "EXPENSE",
    keywords: [
      "benzina",
      "eni",
      "q8",
      "autostrada",
      "telepass",
      "treno",
      "trenitalia",
    ],
  },
  {
    id: "utilities",
    name: "Utenze",
    icon: "💡",
    color: "#8b5cf6",
    type: "EXPENSE",
    keywords: [
      "enel",
      "eni gas",
      "acqua",
      "luce",
      "gas",
      "tim",
      "vodafone",
      "wind",
    ],
  },
  {
    id: "health",
    name: "Salute",
    icon: "🏥",
    color: "#ef4444",
    type: "EXPENSE",
    keywords: ["farmacia", "medico", "ospedale", "dentista"],
  },
  {
    id: "shopping",
    name: "Shopping",
    icon: "🛍️",
    color: "#ec4899",
    type: "EXPENSE",
    keywords: ["amazon", "zalando", "ebay", "mediaworld"],
  },
  {
    id: "subscriptions",
    name: "Abbonamenti",
    icon: "📺",
    color: "#6366f1",
    type: "EXPENSE",
    keywords: ["netflix", "spotify", "amazon prime", "disney", "dazn"],
  },
  {
    id: "insurance",
    name: "Assicurazione",
    icon: "🛡️",
    color: "#14b8a6",
    type: "EXPENSE",
    keywords: ["assicurazione", "polizza", "allianz", "generali", "unipol"],
  },

  // Income
  {
    id: "salary",
    name: "Stipendio",
    icon: "💰",
    color: "#22c55e",
    type: "INCOME",
    keywords: ["stipendio", "cedolino", "busta paga"],
  },
  {
    id: "bonus",
    name: "Bonus",
    icon: "🎁",
    color: "#84cc16",
    type: "INCOME",
    keywords: ["bonus", "premio", "tredicesima", "quattordicesima"],
  },
  {
    id: "refund",
    name: "Rimborso",
    icon: "↩️",
    color: "#06b6d4",
    type: "INCOME",
    keywords: ["rimborso", "storno"],
  },

  // Any
  {
    id: "transfer",
    name: "Giroconto",
    icon: "🔄",
    color: "#64748b",
    type: "TRANSFER",
    keywords: ["giroconto", "bonifico interno"],
  },
  {
    id: "other",
    name: "Altro",
    icon: "📝",
    color: "#94a3b8",
    type: "ANY",
    keywords: [],
  },
];
