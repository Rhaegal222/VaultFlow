import { AppConfiguration, AssetType, AssetAccount, IncomeSource } from "./types";

export const AUCTION_CONSTANTS = {
  BUYERS_PREMIUM: 0.15,
  FIXED_FEE: 100.00,
  DEPOSIT_DEFAULT: 100.00
};

export const CAR_FUND = {
  NAME: 'Mercedes W168',
  MONTHLY_TOTAL: 155.44,
  COSTS: {
    BOLLO: 15.44,
    INSURANCE: 83.33,
    REVISION: 6.67,
    UNFORESEEN: 50.00
  },
  TARGET_NEW_CAR: 22000.00
};

export const BUDGET_CONSTANTS = {
  LIFESTYLE_TOTAL: 500.00
};

// Default Definitions for v1.7.0
export const DEFAULT_ASSETS: AssetAccount[] = [
  {
    id: 'bancoposta',
    name: 'BancoPosta',
    type: AssetType.LIQUIDITY,
    trackingEnabled: true,
    interestConfig: { enabled: false, annualRate: 0 }
  },
  {
    id: 'trade-republic-cash',
    name: 'Trade Republic (Cash)',
    type: AssetType.LIQUIDITY,
    trackingEnabled: true,
    interestConfig: { enabled: true, annualRate: 0.035 } // Approx gross
  },
  {
    id: 'trade-republic-pac',
    name: 'PAC (ETF)',
    type: AssetType.INVESTMENT,
    trackingEnabled: true,
    interestConfig: { enabled: true, annualRate: 0.06 } // Estimated annual
  },
  {
    id: 'physical-cash',
    name: 'Cassa Fisica',
    type: AssetType.PHYSICAL,
    trackingEnabled: true,
    interestConfig: { enabled: false, annualRate: 0 }
  }
];

export const DEFAULT_INCOME: IncomeSource[] = [
  {
    id: 'salary',
    label: 'Stipendio',
    expectedAmount: 1400,
    frequency: 'MONTHLY',
    isStandard: true
  }
];

export const DEFAULT_CONFIG: AppConfiguration = {
  incomeSources: DEFAULT_INCOME,
  assets: DEFAULT_ASSETS,
  profile: {
    vehicle: {
      modelName: 'Mercedes W168',
      costs: {
        bollo: 185.30, 
        insurance: 1000.00,
        revision: 80.00,
        monthlyUnforeseen: 50.00
      },
      savingTarget: 22000.00
    },
    lifestyle: {
      subscriptions: 60.00,
      dailyBudget: 440.00
    }
  },
  lastYearNetWorth: 0,
  currentYear: new Date().getFullYear()
};

export const INITIAL_DATA = {
  // Legacy constants kept for compatibility references if needed, 
  // but actual state uses assetBalances map.
  carFundBalance: 0,
  newCarSavings: 0
};