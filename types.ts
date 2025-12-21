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

export interface Notification {
  id: string;
  type: 'ALERT' | 'TIP' | 'MILESTONE';
  title: string;
  message: string;
  isRead: boolean;
  timestamp: number;
}

export interface AuctionItem {
  id: string;
  name: string;
  platform: AuctionPlatform;
  basePrice: number;
  estimatedHammerPrice: number;
  bidEndTime: string;
  status: 'WATCHING' | 'BIDDING' | 'WON' | 'LOST' | 'IRREVOKABLE';
  ibanType: 'CAPARRA' | 'SALDO';
  notes?: string;
}

export interface Transaction {
  id: string;
  date: string;
  amount: number;
  description: string;
  type: 'INCOME' | 'EXPENSE';
  category: 'SALARY' | 'PENSION' | 'CAR_FUND' | 'LIVING' | 'INVESTMENT' | 'BANK' | 'OTHER';
  isPhysicalCashReintegrated?: boolean;
}

// v1.7.0 Dynamic Models
export interface IncomeSource {
  id: string;
  label: string;
  expectedAmount: number;
  frequency: 'MONTHLY' | 'QUARTERLY' | 'ANNUAL';
  isStandard: boolean; // counts towards monthly surplus
}

export interface AssetAccount {
  id: string;
  name: string;
  type: AssetType;
  trackingEnabled: boolean;
  interestConfig: {
    enabled: boolean;
    annualRate: number; // Net rate (e.g. 0.03 for 3%)
  };
}

export interface VehicleConfig {
  modelName: string;
  costs: {
    bollo: number;
    insurance: number;
    revision: number;
    monthlyUnforeseen: number;
  };
  savingTarget: number;
}

export interface LifestyleConfig {
  subscriptions: number;
  dailyBudget: number;
}

export interface UserProfile {
  // Legacy fields removed/migrated to incomeSources
  vehicle: VehicleConfig;
  lifestyle: LifestyleConfig;
}

export interface AppConfiguration {
  incomeSources: IncomeSource[];
  assets: AssetAccount[];
  profile: UserProfile;
  lastYearNetWorth: number;
  currentYear: number;
}

export interface FinancialState {
  // Map of AssetAccount.id -> Current Value
  assetBalances: Record<string, number>;
  
  // Functional Buckets
  carFundBalance: number;
  newCarSavings: number;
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