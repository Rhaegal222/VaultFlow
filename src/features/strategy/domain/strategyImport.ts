/**
 * Strategy Import - .valueflow file parser
 * Validates and parses strategy files for import
 */

import { Strategy, StrategyStep, StepType, AmountSource } from "./types";

/**
 * .valueflow file structure
 */
export interface ValueflowFile {
  version: string;
  type: "strategy";
  data: {
    name: string;
    description?: string;
    steps: Array<{
      label: string;
      description?: string;
      type: StepType;
      flow: {
        fromAccountId?: string | null;
        toAccountId?: string | null;
        fundId?: string | null;
        amountSource: AmountSource;
        customAmount?: number;
      };
      scheduledDate?: string;
    }>;
  };
}

const VALID_STEP_TYPES: StepType[] = ["INCOME", "EXPENSE", "TRANSFER", "CHECK"];
const VALID_AMOUNT_SOURCES: AmountSource[] = [
  "TOTAL_INCOME",
  "SINKING_FUNDS",
  "LIFESTYLE",
  "SURPLUS",
  "CUSTOM",
];

/**
 * Validates .valueflow file structure
 */
export const validateValueflowFile = (data: unknown): data is ValueflowFile => {
  if (!data || typeof data !== "object") return false;

  const file = data as Record<string, unknown>;

  // Check required fields
  if (typeof file.version !== "string") return false;
  if (file.type !== "strategy") return false;
  if (!file.data || typeof file.data !== "object") return false;

  const fileData = file.data as Record<string, unknown>;
  if (typeof fileData.name !== "string" || fileData.name.trim() === "")
    return false;
  if (!Array.isArray(fileData.steps)) return false;

  // Validate each step
  for (const step of fileData.steps) {
    if (!step || typeof step !== "object") return false;
    const s = step as Record<string, unknown>;

    if (typeof s.label !== "string") return false;
    if (!VALID_STEP_TYPES.includes(s.type as StepType)) return false;

    if (!s.flow || typeof s.flow !== "object") return false;
    const flow = s.flow as Record<string, unknown>;
    if (!VALID_AMOUNT_SOURCES.includes(flow.amountSource as AmountSource))
      return false;
  }

  return true;
};

/**
 * Parses .valueflow file content and creates a Strategy object
 * @param content - JSON string from .valueflow file
 * @returns Strategy object or null if invalid
 */
export const parseValueflowFile = (content: string): Strategy | null => {
  try {
    const parsed = JSON.parse(content);

    if (!validateValueflowFile(parsed)) {
      console.error("Invalid .valueflow file structure");
      return null;
    }

    // Create new Strategy with fresh UUIDs
    const strategy: Strategy = {
      id: crypto.randomUUID(),
      name: parsed.data.name,
      description: parsed.data.description || "",
      steps: parsed.data.steps.map((step, index) => ({
        id: crypto.randomUUID(),
        order: index + 1,
        label: step.label,
        description: step.description || "",
        type: step.type,
        flow: {
          fromAccountId: step.flow.fromAccountId || undefined,
          toAccountId: step.flow.toAccountId || undefined,
          fundId: step.flow.fundId || undefined,
          amountSource: step.flow.amountSource,
          customAmount: step.flow.customAmount,
        },
        scheduledDate: step.scheduledDate,
        isCompleted: false,
      })),
    };

    return strategy;
  } catch (error) {
    console.error("Failed to parse .valueflow file:", error);
    return null;
  }
};

/**
 * Creates a .valueflow file content from a Strategy
 * @param strategy - Strategy to export
 * @returns JSON string for .valueflow file
 */
export const createValueflowFile = (strategy: Strategy): string => {
  const file: ValueflowFile = {
    version: "1.0",
    type: "strategy",
    data: {
      name: strategy.name,
      description: strategy.description,
      steps: strategy.steps.map((step) => ({
        label: step.label,
        description: step.description,
        type: step.type,
        flow: {
          fromAccountId: step.flow.fromAccountId || null,
          toAccountId: step.flow.toAccountId || null,
          fundId: step.flow.fundId || null,
          amountSource: step.flow.amountSource,
          customAmount: step.flow.customAmount,
        },
        scheduledDate: step.scheduledDate,
      })),
    },
  };

  return JSON.stringify(file, null, 2);
};
