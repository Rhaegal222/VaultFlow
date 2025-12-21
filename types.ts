
export enum AssetType {
  LIQUIDITY = 'LIQUIDITY',
  INVESTMENT = 'INVESTMENT',
  PHYSICAL = 'PHYSICAL',
  CRYPTO = 'CRYPTO'
}

export enum StatementStatus {
  DRAFT = 'BOZZA',
  CONFIGURED = 'CONFIGURATO',
  FINALIZED = 'FINALIZZATO'
}

export type Frequency = 'MONTHLY' | 'QUARTERLY' | 'BIANNUAL' | 'ANNUAL' | 'BIENNIAL';

export interface Notification {
  id: string;
  type: 'ALERT' | 'TIP' | 'MILESTONE' | 'TASK';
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
    type: 'fixed_date' | 'date_range';
    dayStart: number;
    dayEnd?: number;
  };
  isReceived: boolean;
  isStandard: boolean;
  frequency: Frequency;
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
  items: FundSubItem[]; 
  targetAmount?: number;
  currentBalance: number;
  linkedVehicleId?: string; // V3.0: Link to garage
  lastAllocated?: string; // Format: YYYY-MM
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
  weeklyBudget: number;
  icon: string;
}

export interface LifestyleConfig {
  subscriptions: SubscriptionItem[];
  budgetCategories: BudgetCategory[];
  dailyBudget: number; // Kept for backwards compatibility
}

// --- V3.0 SPECIALIST MODULES ---

export interface Vehicle {
  id: string;
  name: string; // e.g. Mercedes W168
  plate?: string;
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
  IVG = 'IVG',
  GOBID = 'Gobid',
  ASTE_GIUDIZIARIE = 'Aste Giudiziarie'
}

export interface AuctionItem {
  id: string;
  name: string;
  platform: AuctionPlatform;
  basePrice: number;
  estimatedHammerPrice: number;
  bidEndTime: string;
  status: 'WATCHING' | 'BIDDING' | 'WON' | 'LOST';
  ibanType: 'CAPARRA' | 'SALDO';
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
  interestConfig: {
    enabled: boolean;
    annualRate: number; // Netto (es. 0.5%)
    isCompound: boolean;
  };
  balance: number; // Moved directly here for V3.0 simplicity in listings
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
  assetBalances: Record<string, number>; // Kept for history/separation
  fundBalances: Record<string, number>; 
  monthlyTasks: Record<string, boolean>;
}

// --- STRATEGY ENGINE ---

export interface StrategyStep {
  id: number;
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

// --- CUSTOM STRATEGY TEMPLATES ---

export type AmountSourceType = 'FIXED' | 'INCOME' | 'FUNDS' | 'LIFESTYLE' | 'SURPLUS' | 'CUSTOM';

export interface StrategyStepTemplate {
  id: string;
  order: number;
  label: string;
  description: string;
  actionType: 'CHECK' | 'TRANSFER' | 'REVIEW';
  amountSource: AmountSourceType;
  fixedAmount?: number;
  customFormula?: string;
}

export interface StrategyTemplate {
  id: string;
  name: string;
  description: string;
  isDefault: boolean;
  isEditable: boolean;
  steps: StrategyStepTemplate[];
}

export interface Transaction {
  id: string;
  date: string;
  amount: number;
  description: string;
  type: 'INCOME' | 'EXPENSE';
  category: string;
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
  notifications: Notification[];
  auctions: AuctionItem[];
}

export interface ConfigExportData {
  meta: {
    type: 'CONFIG_ONLY';
    version: string;
    timestamp: number;
  };
  data: Partial<AppConfiguration>;
}