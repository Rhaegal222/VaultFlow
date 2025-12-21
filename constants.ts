import { AppConfiguration, BudgetCategory } from "./types";

export const APP_METADATA = {
  NAME: "VaultFlow",
  VERSION: "3.0.0",
  CODENAME: "Efficient Core",
  YEAR: new Date().getFullYear(),
  COPYRIGHT: "Protocollo 2026",
};

export const DEFAULT_ASSETS = [];

// Zero-Data: No default income
export const DEFAULT_INCOME = [];

// Zero-Data: No default funds
export const DEFAULT_SINKING_FUNDS = [];

// Default Budget Categories
export const DEFAULT_BUDGET_CATEGORIES: BudgetCategory[] = [
  { id: "groceries", name: "Spesa Alimentare", weeklyBudget: 0, icon: "🛒" },
  {
    id: "entertainment",
    name: "Svago & Intrattenimento",
    weeklyBudget: 0,
    icon: "🎬",
  },
  {
    id: "transport",
    name: "Carburante & Trasporti",
    weeklyBudget: 0,
    icon: "🚗",
  },
  { id: "clothing", name: "Abbigliamento", weeklyBudget: 0, icon: "👕" },
  { id: "dining", name: "Ristoranti & Bar", weeklyBudget: 0, icon: "🍽️" },
  { id: "misc", name: "Varie", weeklyBudget: 0, icon: "⚡" },
];

// Fund Templates for dropdown
export const FUND_TEMPLATES = {
  car_deposit: {
    id: "car_deposit",
    name: "Anticipo Auto",
    icon: "🚘",
    items: [
      {
        label: "Acconto",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "MONTHLY" as const,
      },
      {
        label: "Passaggio Proprietà",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "MONTHLY" as const,
      },
      {
        label: "Prima Assicurazione",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "MONTHLY" as const,
      },
    ],
  },
  car_maintenance: {
    id: "car_maintenance",
    name: "Manutenzione Auto",
    icon: "🔧",
    items: [
      {
        label: "Bollo",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "ANNUAL" as const,
      },
      {
        label: "Assicurazione",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "ANNUAL" as const,
      },
      {
        label: "Revisione",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "BIENNIAL" as const,
      },
      {
        label: "Tagliando",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "ANNUAL" as const,
      },
    ],
  },
  travel: {
    id: "travel",
    name: "Viaggio",
    icon: "✈️",
    items: [
      {
        label: "Volo/Trasporto",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "MONTHLY" as const,
      },
      {
        label: "Alloggio",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "MONTHLY" as const,
      },
      {
        label: "Attività",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "MONTHLY" as const,
      },
      {
        label: "Budget Giornaliero",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "MONTHLY" as const,
      },
    ],
  },
  emergency: {
    id: "emergency",
    name: "Fondo Emergenze",
    icon: "🛡️",
    items: [
      {
        label: "Emergenze (6 mesi spese)",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "MONTHLY" as const,
      },
    ],
  },
  tech: {
    id: "tech",
    name: "Acquisto Tech",
    icon: "💻",
    items: [
      {
        label: "Dispositivo",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "MONTHLY" as const,
      },
      {
        label: "Accessori",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "MONTHLY" as const,
      },
    ],
  },
  home: {
    id: "home",
    name: "Casa",
    icon: "🏠",
    items: [
      {
        label: "Manutenzione",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "ANNUAL" as const,
      },
      {
        label: "Arredamento",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "MONTHLY" as const,
      },
    ],
  },
  garage: {
    id: "garage",
    name: "Garage / Box",
    icon: "🅿️",
    items: [
      {
        label: "Affitto",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "MONTHLY" as const,
      },
      {
        label: "Spese Condominiali",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "ANNUAL" as const,
      },
    ],
  },
};

// Zero-Data: No default lifestyle costs
export const DEFAULT_LIFESTYLE = {
  subscriptions: [],
  budgetCategories: DEFAULT_BUDGET_CATEGORIES,
  dailyBudget: 0,
};

// Default Strategies (V3.2.0)
export const DEFAULT_STRATEGIES: any[] = [
  {
    id: "inverse_atm",
    name: "Bancomat Inverso",
    description: "Protocollo automatico di allocazione del reddito.",
    steps: [
      {
        id: "step_income_verify",
        order: 1,
        label: "Verifica Accredito Entrate",
        description: "Verifica accredito flussi di reddito.",
        type: "CHECK",
        flow: { amountSource: "TOTAL_INCOME" },
        isCompleted: false,
      },
      {
        id: "step_funds",
        order: 2,
        label: "Accantonamento Fondi Speciali",
        description: "Accantonamento quote fondi e obiettivi.",
        type: "TRANSFER",
        flow: { amountSource: "SINKING_FUNDS" },
        isCompleted: false,
      },
      {
        id: "step_lifestyle",
        order: 3,
        label: "Segregazione Budget Vita & Costi",
        description: "Copertura abbonamenti e budget spese.",
        type: "TRANSFER",
        flow: { amountSource: "LIFESTYLE" },
        isCompleted: false,
      },
      {
        id: "step_cash",
        order: 4,
        label: "Reintegro Cassa Fisica (Cash)",
        description: "Verifica consistenza portafoglio.",
        type: "CHECK",
        flow: { amountSource: "CUSTOM", customAmount: 0 },
        isCompleted: false,
      },
      {
        id: "step_surplus",
        order: 5,
        label: "Bonifico Surplus (Investimenti)",
        description: "Eccedenza verso Investimenti/PAC.",
        type: "TRANSFER",
        flow: { amountSource: "SURPLUS" },
        isCompleted: false,
      },
    ],
  },
];

export const DEFAULT_CONFIG: AppConfiguration = {
  currentYear: new Date().getFullYear(),
  language: "it",
  incomeSources: [],
  assets: [],
  sinkingFunds: [],
  profile: {
    lifestyle: DEFAULT_LIFESTYLE,
    vehicles: [],
  } as any,
  strategies: DEFAULT_STRATEGIES, // Init with Default
  activeStrategyId: "inverse_atm",
  lastYearNetWorth: 0,
};
