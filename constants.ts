import { AppConfiguration } from "./types";

export const APP_METADATA = {
  NAME: 'VaultFlow',
  VERSION: '3.0.0',
  CODENAME: 'Efficient Core',
  YEAR: new Date().getFullYear(),
  COPYRIGHT: 'Protocollo 2026'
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
    lifestyle: DEFAULT_LIFESTYLE,
    vehicles: []
  } as any,
  lastYearNetWorth: 0,
};