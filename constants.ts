import { AppConfiguration } from "./types";

export const APP_METADATA = {
  NAME: 'VaultFlow',
  VERSION: '2.9.0',
  CODENAME: 'Zero-Data Protocol',
  YEAR: new Date().getFullYear(),
  COPYRIGHT: 'Protocollo 2026'
};

export const AUCTION_CONSTANTS = {
  BUYERS_PREMIUM: 0.15,
  FIXED_FEE: 100.00,
  DEPOSIT_DEFAULT: 100.00
};

export const DEFAULT_ASSETS = [];

// Zero-Data: No default income
export const DEFAULT_INCOME = [];

// Zero-Data: No default funds
export const DEFAULT_SINKING_FUNDS = [];

// Zero-Data: No default lifestyle costs
export const DEFAULT_LIFESTYLE = {
  subscriptions: [],
  dailyBudget: 0 
};

export const DEFAULT_CONFIG: AppConfiguration = {
  currentYear: new Date().getFullYear(),
  language: 'it',
  incomeSources: [],
  assets: [],
  sinkingFunds: [],
  profile: {
    lifestyle: DEFAULT_LIFESTYLE
  } as any,
  lastYearNetWorth: 0,
};