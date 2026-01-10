/**
 * CSV Import Service for Bank Transactions
 * Parses CSV files based on bank profile configuration
 */

import {
  Transaction,
  TransactionType,
  CsvParserConfig,
  TransactionCategory,
  DEFAULT_CATEGORIES,
  BankProfile,
} from "../domain/types";
import { getBankProfile } from "./bankProfiles";

interface ParseResult {
  success: boolean;
  transactions: Transaction[];
  errors: string[];
  warnings: string[];
  duplicatesSkipped: number;
}

interface RawRow {
  [key: string]: string;
}

/**
 * Parse a date string according to the bank's format
 */
const parseDate = (dateStr: string, format: string): string => {
  const cleanDate = dateStr.trim();

  // Handle common formats
  if (format === "YYYY-MM-DD") {
    return cleanDate; // Already ISO
  }

  if (format === "DD/MM/YYYY") {
    const [day, month, year] = cleanDate.split("/");
    return `${year}-${month.padStart(2, "0")}-${day.padStart(2, "0")}`;
  }

  if (format === "DD.MM.YYYY") {
    const [day, month, year] = cleanDate.split(".");
    return `${year}-${month.padStart(2, "0")}-${day.padStart(2, "0")}`;
  }

  if (format === "DD MMM YYYY") {
    // e.g. "24 Dec 2024"
    const months: Record<string, string> = {
      Jan: "01",
      Feb: "02",
      Mar: "03",
      Apr: "04",
      May: "05",
      Jun: "06",
      Jul: "07",
      Aug: "08",
      Sep: "09",
      Oct: "10",
      Nov: "11",
      Dec: "12",
    };
    const parts = cleanDate.split(" ");
    if (parts.length === 3) {
      const day = parts[0].padStart(2, "0");
      const month = months[parts[1]] || "01";
      const year = parts[2];
      return `${year}-${month}-${day}`;
    }
  }

  // Fallback: try to parse as Date
  const parsed = new Date(cleanDate);
  if (!isNaN(parsed.getTime())) {
    return parsed.toISOString().split("T")[0];
  }

  return cleanDate; // Return as-is if parsing fails
};

/**
 * Parse amount string, handling different decimal separators
 */
const parseAmount = (
  amountStr: string,
  decimalSeparator: "." | ","
): number => {
  if (!amountStr || amountStr.trim() === "") return 0;

  let cleaned = amountStr.trim();

  // Remove currency symbols and spaces
  cleaned = cleaned.replace(/[€$£\s]/g, "");

  // Handle decimal separator
  if (decimalSeparator === ",") {
    // Italian format: 1.234,56 → 1234.56
    cleaned = cleaned.replace(/\./g, "").replace(",", ".");
  } else {
    // US format: 1,234.56 → 1234.56
    cleaned = cleaned.replace(/,/g, "");
  }

  const value = parseFloat(cleaned);
  return isNaN(value) ? 0 : value;
};

/**
 * Get column value by index or header name
 */
const getColumnValue = (
  row: RawRow,
  column: number | string,
  headers: string[]
): string => {
  if (typeof column === "number") {
    return row[headers[column]] || "";
  }
  return row[column] || "";
};

/**
 * Auto-categorize transaction based on description keywords
 */
const autoCategorizeFn = (
  description: string,
  categories: TransactionCategory[]
): string | undefined => {
  const lowerDesc = description.toLowerCase();

  for (const cat of categories) {
    if (cat.keywords) {
      for (const keyword of cat.keywords) {
        if (lowerDesc.includes(keyword.toLowerCase())) {
          return cat.id;
        }
      }
    }
  }

  return undefined;
};

/**
 * Determine transaction type from amount
 */
const determineType = (
  amount: number,
  debit?: number,
  credit?: number
): { type: TransactionType; finalAmount: number } => {
  // If we have separate debit/credit columns
  if (debit !== undefined && credit !== undefined) {
    if (credit > 0) {
      return { type: "INCOME", finalAmount: credit };
    }
    if (debit > 0) {
      return { type: "EXPENSE", finalAmount: debit };
    }
    // Both zero or missing
    return { type: "EXPENSE", finalAmount: 0 };
  }

  // Single amount column
  if (amount >= 0) {
    return { type: "INCOME", finalAmount: amount };
  }
  return { type: "EXPENSE", finalAmount: Math.abs(amount) };
};

/**
 * Parse CSV content using bank profile configuration
 */
export const parseCSV = (
  content: string,
  bankProfileId: string,
  targetAssetId: string,
  existingTransactions: Transaction[] = []
): ParseResult => {
  // Strip BOM if present
  const cleanContent = content.replace(/^\uFEFF/, "");

  const profile = getBankProfile(bankProfileId);
  const result: ParseResult = {
    success: false,
    transactions: [],
    errors: [],
    warnings: [],
    duplicatesSkipped: 0,
  };

  if (!profile) {
    result.errors.push(`Profilo banca "${bankProfileId}" non trovato`);
    return result;
  }

  // Create signatures for existing transactions (to detect duplicates)
  // Signature: Date|Amount|Description (normalized)
  const existingSignatures = new Set<string>();
  existingTransactions.forEach((tx) => {
    // We use Math.abs for amount because sometimes import might have diff sign convention vs stored
    const signature = `${tx.date}|${Math.abs(tx.amount).toFixed(
      2
    )}|${tx.description.trim().toLowerCase()}`;
    existingSignatures.add(signature);
  });

  const config = profile.csvConfig;

  try {
    // Split into lines
    const lines = cleanContent.split(/\r?\n/).filter((line) => line.trim());

    // Skip header rows if configured
    const startIndex = (config.skipRows || 0) + (config.hasHeader ? 1 : 0);
    const headerIndex = config.skipRows || 0;

    if (lines.length <= startIndex) {
      result.errors.push("File CSV vuoto o senza dati");
      return result;
    }

    // Parse headers
    const headerLine = lines[headerIndex];
    const headers = headerLine
      .split(config.delimiter)
      .map((h) => h.trim().replace(/^["']|["']$/g, ""));

    // Parse data rows
    for (let i = startIndex; i < lines.length; i++) {
      const line = lines[i];
      const values = line
        .split(config.delimiter)
        .map((v) => v.trim().replace(/^["']|["']$/g, ""));

      // Create row object
      const row: RawRow = {};
      headers.forEach((header, idx) => {
        row[header] = values[idx] || "";
      });

      try {
        // Extract values
        const dateStr = getColumnValue(row, config.columns.date, headers);
        const description = getColumnValue(
          row,
          config.columns.description,
          headers
        );

        // Parse amounts
        let amount = 0;
        let debit: number | undefined;
        let credit: number | undefined;

        if (config.columns.amount) {
          amount = parseAmount(
            getColumnValue(row, config.columns.amount, headers),
            config.decimalSeparator
          );
        }
        if (config.columns.debit) {
          debit = parseAmount(
            getColumnValue(row, config.columns.debit, headers),
            config.decimalSeparator
          );
        }
        if (config.columns.credit) {
          credit = parseAmount(
            getColumnValue(row, config.columns.credit, headers),
            config.decimalSeparator
          );
        }

        // Skip empty rows
        if (!dateStr || (!amount && !debit && !credit)) {
          continue;
        }

        const { type, finalAmount } = determineType(amount, debit, credit);

        // Parse reference if available
        const reference = config.columns.reference
          ? getColumnValue(row, config.columns.reference, headers)
          : undefined;

        // Parse value date if available
        const valueDateStr = config.columns.valueDate
          ? getColumnValue(row, config.columns.valueDate, headers)
          : undefined;
        const valueDate = valueDateStr
          ? parseDate(valueDateStr, config.dateFormat)
          : undefined;

        const parsedDate = parseDate(dateStr, config.dateFormat);

        // CHECK DUPLICATE
        const signature = `${parsedDate}|${finalAmount.toFixed(2)}|${description
          .trim()
          .toLowerCase()}`;

        if (existingSignatures.has(signature)) {
          result.duplicatesSkipped++;
          continue;
        }

        // Auto-categorize
        const categoryId = autoCategorizeFn(description, DEFAULT_CATEGORIES);

        // V0.3.1 FIX: Check if category implies a TRANSFER type (e.g. Giroconto)
        let finalType = type;
        if (categoryId) {
          const category = DEFAULT_CATEGORIES.find((c) => c.id === categoryId);
          if (category?.type === "TRANSFER") {
            finalType = "TRANSFER";
          }
        }

        const transaction: Transaction = {
          id: crypto.randomUUID(),
          date: parsedDate,
          valueDate, // Data Valuta - when transaction actually happened
          amount: finalAmount,
          type: finalType,
          description,
          categoryId,
          // For transfers, correctly assign source/dest based on flow direction relative to this account
          fromAssetId:
            finalType === "EXPENSE" ||
            (finalType === "TRANSFER" && type === "EXPENSE")
              ? targetAssetId
              : undefined,
          toAssetId:
            finalType === "INCOME" ||
            (finalType === "TRANSFER" && type === "INCOME")
              ? targetAssetId
              : undefined,
          isReconciled: false,
          importSource: "CSV",
          importRef: reference,
        };

        result.transactions.push(transaction);
      } catch (rowError) {
        result.warnings.push(`Riga ${i + 1}: errore parsing - ${rowError}`);
      }
    }

    result.success = result.transactions.length > 0;

    if (result.transactions.length === 0) {
      if (result.duplicatesSkipped > 0) {
        // It's not an error if we found transactions but they were all duplicates
        // Just no NEW transactions.
        // Note: UI handles success=false but duplicatesSkipped > 0 specially?
        // Let's assume success only tracks if we have NEW transactions to import.
      } else {
        result.errors.push("Nessuna transazione valida trovata nel file");
      }
    }
  } catch (error) {
    result.errors.push(`Errore parsing CSV: ${error}`);
  }

  return result;
};

/**
 * Detect bank profile from CSV content (auto-detection)
 */
export const detectBankProfile = (
  content: string,
  profiles: BankProfile[]
): BankProfile | null => {
  // Strip BOM if present
  const cleanContent = content.replace(/^\uFEFF/, "");

  const firstLines = cleanContent
    .split(/\r?\n/)
    .slice(0, 5)
    .join("\n")
    .toLowerCase();

  // Check for bank-specific patterns
  for (const profile of profiles) {
    const config = profile.csvConfig;

    // Check if headers match expected column names
    const expectedColumns = Object.values(config.columns).filter(
      (c) => typeof c === "string"
    ) as string[];

    const matchCount = expectedColumns.filter((col) =>
      firstLines.includes(col.toLowerCase())
    ).length;

    if (matchCount >= expectedColumns.length * 0.7) {
      return profile;
    }
  }

  return null;
};

/**
 * Validate CSV file before parsing
 */
export const validateCSV = (
  content: string
): { valid: boolean; error?: string } => {
  if (!content || content.trim().length === 0) {
    return { valid: false, error: "File vuoto" };
  }

  const lines = content.split(/\r?\n/).filter((l) => l.trim());
  if (lines.length < 2) {
    return { valid: false, error: "File troppo corto (minimo 2 righe)" };
  }

  return { valid: true };
};
