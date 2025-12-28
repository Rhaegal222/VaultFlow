export enum AssetType {
  LIQUIDITY = "LIQUIDITY",
  INVESTMENT = "INVESTMENT",
  PHYSICAL = "PHYSICAL",
  CRYPTO = "CRYPTO",
  PIGGY_BANK = "PIGGY_BANK",
  ALLOCATION = "ALLOCATION",
}

export enum StatementStatus {
  DRAFT = "BOZZA",
  CONFIGURED = "CONFIGURATO",
  FINALIZED = "FINALIZZATO",
}

export type Frequency =
  | "WEEKLY"
  | "BIWEEKLY"
  | "MONTHLY"
  | "QUARTERLY"
  | "BIANNUAL"
  | "ANNUAL"
  | "BIENNIAL";

export type AmountSource =
  | "TOTAL_INCOME"
  | "SINKING_FUNDS"
  | "LIFESTYLE"
  | "SURPLUS"
  | "CUSTOM"
  | "INCOME_SOURCE";
export type StepType = "INCOME" | "EXPENSE" | "TRANSFER" | "CHECK";

// Alert Types (Step-based)
export type {
  AlertSeverity,
  StepAlertConfig,
  StepAlertType,
  StepAlertResult,
} from "../features/strategy/domain/alertTypes";

export interface Notification {
  id: string;
  type: "ALERT" | "TIP" | "MILESTONE" | "TASK";
  title: string;
  message: string;
  isRead: boolean;
  timestamp: number;
}

// --- V3.0 ASSET LOGIC ---

export interface IncomeSource {
  id: string;
  label: string;
  expectedAmount: number;
  arrivalConfig?: {
    type: "fixed_date" | "date_range";
    dayStart: number;
    dayEnd?: number;
  };
  isReceived: boolean; // Legacy - kept for backwards compatibility
  isStandard: boolean;
  frequency: Frequency;
  depositAssetId?: string;
  /** Map of YYYY-MM -> receipt date (YYYY-MM-DD) when income was received */
  monthlyReceipts?: Record<string, string>;
  /** Keywords to match transactions automatically (e.g. "Stipendio", "Cedola") */
  keywords?: string[];
  startDate?: string; // YYYY-MM-DD
  endDate?: string; // YYYY-MM-DD
  monthlyAmounts?: Record<string, number>; // YYYY-MM -> Real Amount
  hasThirteenthMonth?: boolean;
  hasFourteenthMonth?: boolean;
}

export interface FundSubItem {
  id: string;
  label: string;
  monthlyAllocation: number;
  nominalAmount: number;
  frequency: Frequency;
  isEssential: boolean;
}

export interface SinkingFund {
  id: string;
  name: string;
  icon?: string;
  items: FundSubItem[];
  targetAmount?: number;
  /** @deprecated Use globalBalances.funds[id] instead - kept for migration */
  currentBalance?: number;
  linkedVehicleId?: string;
  linkedAssetId?: string;
  lastAllocated?: string; // Format: YYYY-MM
  deadline?: string; // ISO Date for "Goal with Deadline"
}

export interface SubscriptionItem {
  id: string;
  name: string;
  cost: number;
  isShared: boolean;
  renewalDay?: number;
  isPaid?: boolean;
  frequency: Frequency;
}

export interface BudgetCategory {
  id: string;
  name: string;
  amount: number;
  frequency: Frequency;
  icon: string;
}

export interface BudgetExpense {
  id: string;
  date: string;
  amount: number;
  description: string;
  categoryId?: string;
}

export enum BudgetAllocationType {
  PERCENTAGE_20 = "PERCENTAGE_20",
  PERCENTAGE_10 = "PERCENTAGE_10",
  FIXED = "FIXED",
}

export interface BudgetConfig {
  budgetAssetId?: string;
  allocationType: BudgetAllocationType;
  fixedAmount?: number;
  monthlyExpenses: Record<string, BudgetExpense[]>;
}

export interface LifestyleConfig {
  subscriptions: SubscriptionItem[];
  budgetCategories: BudgetCategory[];
  budgetConfig?: BudgetConfig;
}

// --- V3.0 SPECIALIST MODULES ---

export interface Vehicle {
  id: string;
  name: string; // e.g. Mercedes W168
  plate?: string;
  value?: number;
  costs: {
    tax: number; // Bollo
    insurance: number; // Assicurazione
    insuranceFreq?: Frequency; // Frequenza pagamento assicurazione
    inspection: number; // Revisione (Biennale solitamente)
    maintenance: number; // Tagliando/Imprevisti
    maintenanceFreq?: Frequency; // Frequenza manutenzione
  };
}

export enum AuctionPlatform {
  IVG = "IVG",
  GOBID = "Gobid",
  ASTE_GIUDIZIARIE = "Aste Giudiziarie",
}

export interface AuctionItem {
  id: string;
  name: string;
  platform: AuctionPlatform;
  basePrice: number;
  estimatedHammerPrice: number;
  bidEndTime: string;
  status: "WATCHING" | "BIDDING" | "WON" | "LOST";
  ibanType: "CAPARRA" | "SALDO";
  notes: string;
}

export interface UserProfile {
  lifestyle: LifestyleConfig;
  vehicles: Vehicle[];
}

export interface AssetAccount {
  id: string;
  name: string;
  type: AssetType;
  trackingEnabled: boolean;
  currency?: string; // Multi-currency support (default: base currency)
  interestConfig: {
    enabled: boolean;
    annualRate: number; // Netto (es. 0.5%)
    isCompound: boolean;
  };
  balance: number; // Moved directly here for V3.0 simplicity in listings
}

import { DebtItem } from "../features/debt/domain/types"; // Import the type

export interface AppConfiguration {
  currentYear: number;
  language: "it" | "en" | "de" | "es" | "fr";
  country: string; // ISO country code (IT, US, DE, etc.)
  currency: string;
  incomeSources: IncomeSource[];
  assets: AssetAccount[];
  sinkingFunds: SinkingFund[];
  debts: DebtItem[];
  profile: UserProfile;
  strategies: Strategy[];
  activeStrategyId?: string;
  lastYearNetWorth: number;
}

export interface FinancialState {
  assetBalances: Record<string, number>; // Kept for history/separation
  fundBalances: Record<string, number>;
  monthlyTasks: Record<string, boolean>;
}

// --- STRATEGY ENGINE ---

export interface StrategyStep {
  id: string;
  order: number;
  label: string;
  description: string;
  type: StepType;
  flow: {
    fromAccountId?: string;
    toAccountId?: string;
    amountSource: AmountSource;
    customAmount?: number;
    incomeSourceId?: string;
  };
  isCompleted: boolean;
}

export interface Strategy {
  id: string;
  name: string;
  description?: string;
  steps: StrategyStep[];
}

export interface StrategyTask {
  id: string;
  step: number;
  label: string;
  targetAmount: number;
  actionType: "CHECK" | "TRANSFER";
  isCompleted: boolean;
}

export interface Transaction {
  id: string;
  date: string;
  valueDate?: string; // New: Data Valuta
  amount: number;
  description: string;
  type: "INCOME" | "EXPENSE" | "TRANSFER" | "SET";
  category: string;
  categoryId?: string; // New: Category ID
  fromAssetId?: string;
  toAssetId?: string;
  importSource?: string; // "MANUAL" | "CSV"
  importRef?: string;
  isReconciled?: boolean;
  notes?: string;
}

export type MonthStatus = "OPEN" | "FINALIZED";

export interface StrategyStepProgress {
  stepId: string;
  isCompleted: boolean;
  completedAt?: number; // timestamp
}

export interface MonthlyData {
  monthIndex: number; // 0-11
  status: MonthStatus;

  /** SSOT: End-of-month balances (after all operations) */
  endingBalances: {
    assets: Record<string, number>;
    funds: Record<string, number>;
  };

  /** Strategy progress for this month */
  strategyProgress: StrategyStepProgress[];

  /** @deprecated SSOT is YearlyData.transactions - kept for backward compatibility */
  transactions?: Transaction[];

  /** Interest applied this month (for audit) */
  interestApplied?: Record<string, number>;
}

export interface YearlyData {
  configuration: AppConfiguration;
  months: Record<number, MonthlyData>; // 0-11
  isFinalized: boolean;

  /** Year-global cumulative balances - persist across all months */
  globalBalances: {
    funds: Record<string, number>;
    assets: Record<string, number>;
  };

  // LEGACY (deprecated, kept for migration)
  financials?: FinancialState;
  transactions?: Transaction[];
}

export interface ProtocolData {
  meta: {
    version: string;
    timestamp: number;
  };
  activeYear: number;
  yearsData: Record<number, YearlyData>;
  notifications: Notification[];
  auctions: AuctionItem[];
}

export interface ConfigExportData {
  meta: {
    type: "CONFIG_ONLY";
    version: string;
    timestamp: number;
  };
  data: Partial<AppConfiguration>;
}
