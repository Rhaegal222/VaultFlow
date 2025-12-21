
export enum AssetType {
  LIQUIDITY = 'LIQUIDITY',
  INVESTMENT = 'INVESTMENT',
  PHYSICAL = 'PHYSICAL',
  CRYPTO = 'CRYPTO'
}

export enum AuctionPlatform {
  IVG = 'IVG',
  GOBID = 'Gobid'
}

export enum StatementStatus {
  DRAFT = 'BOZZA',
  CONFIGURED = 'CONFIGURATO',
  FINALIZED = 'FINALIZZATO'
}

export type Frequency = 'MONTHLY' | 'QUARTERLY' | 'ANNUAL' | 'BIENNIAL';

export interface Notification {
  id: string;
  type: 'ALERT' | 'TIP' | 'MILESTONE' | 'TASK';
  title: string;
  message: string;
  isRead: boolean;
  timestamp: number;
}

// --- V2.0 ATOMIC MODELS ---

export interface IncomeSource {
  id: string;
  label: string;
  expectedAmount: number;
  arrivalConfig?: {
    type: 'fixed_date' | 'date_range';
    dayStart: number; // e.g. 27
    dayEnd?: number;  // e.g. 5
  };
  isReceived: boolean; // Monthly toggle
  isStandard: boolean;
  frequency: Frequency;
}

export interface FundSubItem {
  id: string;
  label: string;
  monthlyAllocation: number; // Derived/Normalized value
  nominalAmount: number; // The input value
  frequency: Frequency;
  isEssential: boolean;
}

export interface SinkingFund {
  id: string;
  name: string;
  items: FundSubItem[]; 
  targetAmount?: number;
  currentBalance: number;
}

export interface SubscriptionItem {
  id: string;
  name: string;
  cost: number; // Nominal Cost
  isShared: boolean;
  renewalDay?: number;
  isPaid?: boolean;
  frequency: Frequency;
}

export interface LifestyleConfig {
  subscriptions: SubscriptionItem[];
  dailyBudget: number; // Variabile
}

export interface UserProfile {
  lifestyle: LifestyleConfig;
  vehicle?: any;
}

export interface AssetAccount {
  id: string;
  name: string;
  type: AssetType;
  trackingEnabled: boolean;
  interestConfig: {
    enabled: boolean;
    annualRate: number;
  };
}

export interface AppConfiguration {
  currentYear: number;
  language: 'it' | 'en';
  incomeSources: IncomeSource[];
  assets: AssetAccount[];
  sinkingFunds: SinkingFund[];
  profile: UserProfile;
  lastYearNetWorth: number;
}

export interface FinancialState {
  assetBalances: Record<string, number>;
  fundBalances: Record<string, number>; 
  monthlyTasks: Record<string, boolean>;
}

// --- STRATEGY ENGINE ---

export interface StrategyStep {
  id: number; // 1 to 5
  label: string;
  description: string;
  status: 'PENDING' | 'COMPLETED' | 'SKIPPED';
  targetAmount: number;
  currentAmount: number;
  actionRequired?: string;
}

export interface StrategyTask {
  id: string;
  step: number;
  label: string;
  targetAmount?: number;
  actionType: 'CHECK' | 'TRANSFER';
  isCompleted: boolean;
}

export interface Transaction {
  id: string;
  date: string;
  amount: number;
  description: string;
  type: 'INCOME' | 'EXPENSE';
  category: string;
}

export interface AuctionItem {
  id: string;
  name: string;
  platform: AuctionPlatform;
  basePrice: number;
  estimatedHammerPrice: number;
  bidEndTime: string;
  status: string;
  ibanType: string;
  notes?: string;
}

export interface YearlyData {
  financials: FinancialState;
  configuration: AppConfiguration;
  transactions: Transaction[];
  isFinalized: boolean;
}

export interface ProtocolData {
  meta: {
    version: string;
    timestamp: number;
  };
  activeYear: number;
  yearsData: Record<number, YearlyData>;
  auctions: AuctionItem[];
  notifications: Notification[];
}

export interface ConfigExportData {
  meta: {
    type: 'CONFIG_ONLY';
    version: string;
    timestamp: number;
  };
  data: Partial<AppConfiguration>;
}

export interface MonthlyProjection {
  month: string;
  liquid: number;
  invested: number;
  total: number;
}

export interface AuctionCostBreakdown {
  hammerPrice: number;
  buyersPremium: number;
  fixedFee: number;
  totalCost: number;
  depositRequired: number;
  balanceToPay: number;
}