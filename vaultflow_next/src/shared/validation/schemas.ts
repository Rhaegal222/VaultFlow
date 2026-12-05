/**
 * VaultFlow Validation Schemas
 *
 * Zod schemas for runtime validation of all core entities.
 * Ensures data integrity before saving to state or localStorage.
 */

import { z } from "zod";

// --- Base Types ---

export const FrequencySchema = z.enum([
  "WEEKLY",
  "BIWEEKLY",
  "MONTHLY",
  "QUARTERLY",
  "BIANNUAL",
  "ANNUAL",
  "BIENNIAL",
]);

export const AssetTypeSchema = z.enum([
  "LIQUIDITY",
  "INVESTMENT",
  "PHYSICAL",
  "CRYPTO",
  "PIGGY_BANK",
  "ALLOCATION",
]);

export const StepTypeSchema = z.enum([
  "INCOME",
  "EXPENSE",
  "TRANSFER",
  "CHECK",
]);

export const AmountSourceSchema = z.enum([
  "TOTAL_INCOME",
  "SINKING_FUNDS",
  "LIFESTYLE",
  "SURPLUS",
  "CUSTOM",
  "INCOME_SOURCE",
]);

// --- Entity Schemas ---

export const IncomeSourceSchema = z.object({
  id: z.string().min(1),
  label: z.string().min(1).max(100),
  expectedAmount: z.number().min(0),
  arrivalConfig: z
    .object({
      type: z.enum(["fixed_date", "date_range"]),
      dayStart: z.number().min(1).max(31),
      dayEnd: z.number().min(1).max(31).optional(),
    })
    .optional(),
  isReceived: z.boolean(),
  isStandard: z.boolean(),
  frequency: FrequencySchema,
  depositAssetId: z.string().optional(),
});

export const AssetAccountSchema = z.object({
  id: z.string().min(1),
  name: z.string().min(1).max(100),
  type: AssetTypeSchema,
  trackingEnabled: z.boolean(),
  interestConfig: z.object({
    enabled: z.boolean(),
    annualRate: z.number().min(0).max(100),
    isCompound: z.boolean(),
  }),
  balance: z.number(),
});

export const FundSubItemSchema = z.object({
  id: z.string().min(1),
  label: z.string().min(1).max(100),
  monthlyAllocation: z.number().min(0),
  nominalAmount: z.number().min(0),
  frequency: FrequencySchema,
  isEssential: z.boolean(),
});

export const SinkingFundSchema = z.object({
  id: z.string().min(1),
  name: z.string().min(1).max(100),
  icon: z.string().optional(),
  items: z.array(FundSubItemSchema),
  targetAmount: z.number().min(0).optional(),
  currentBalance: z.number(),
  linkedVehicleId: z.string().optional(),
  linkedAssetId: z.string().optional(),
  lastAllocated: z.string().optional(),
  deadline: z.string().optional(),
});

export const StrategyStepSchema = z.object({
  id: z.string().min(1),
  order: z.number().min(1),
  label: z.string().min(1).max(200),
  description: z.string().max(500),
  type: StepTypeSchema,
  flow: z.object({
    fromAccountId: z.string().optional(),
    toAccountId: z.string().optional(),
    amountSource: AmountSourceSchema,
    customAmount: z.number().optional(),
    incomeSourceId: z.string().optional(),
  }),
  isCompleted: z.boolean(),
  scheduledDate: z.string().optional(),
  fundId: z.string().optional(),
});

export const StrategySchema = z.object({
  id: z.string().min(1),
  name: z.string().min(1).max(100),
  description: z.string().max(500).optional(),
  steps: z.array(StrategyStepSchema),
});

export const VehicleSchema = z.object({
  id: z.string().min(1),
  name: z.string().min(1).max(100),
  plate: z.string().max(20).optional(),
  costs: z.object({
    tax: z.number().min(0),
    insurance: z.number().min(0),
    insuranceFreq: FrequencySchema.optional(),
    inspection: z.number().min(0),
    maintenance: z.number().min(0),
    maintenanceFreq: FrequencySchema.optional(),
  }),
});

export const TransactionSchema = z.object({
  id: z.string().min(1),
  date: z.string(), // ISO date
  amount: z.number(),
  description: z.string().max(500),
  type: z.enum(["INCOME", "EXPENSE", "TRANSFER", "SET"]),
  category: z.string(),
  fromAssetId: z.string().optional(),
  toAssetId: z.string().optional(),
});

// --- Validation Helpers ---

/**
 * Validate an income source, returns sanitized data or null if invalid
 */
export const validateIncomeSource = (
  data: unknown
): z.infer<typeof IncomeSourceSchema> | null => {
  const result = IncomeSourceSchema.safeParse(data);
  return result.success ? result.data : null;
};

/**
 * Validate an asset account, returns sanitized data or null if invalid
 */
export const validateAsset = (
  data: unknown
): z.infer<typeof AssetAccountSchema> | null => {
  const result = AssetAccountSchema.safeParse(data);
  return result.success ? result.data : null;
};

/**
 * Validate a strategy, returns sanitized data or null if invalid
 */
export const validateStrategy = (
  data: unknown
): z.infer<typeof StrategySchema> | null => {
  const result = StrategySchema.safeParse(data);
  return result.success ? result.data : null;
};

/**
 * Generic validation with error details
 */
export const validateWithErrors = <T>(
  schema: z.ZodSchema<T>,
  data: unknown
): { success: true; data: T } | { success: false; errors: string[] } => {
  const result = schema.safeParse(data);
  if (result.success) {
    return { success: true, data: result.data };
  }
  return {
    success: false,
    errors: result.error.issues.map((e) => `${e.path.join(".")}: ${e.message}`),
  };
};
