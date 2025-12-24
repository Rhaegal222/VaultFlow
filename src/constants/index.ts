import { AppConfiguration, BudgetCategory } from "@types";

export const APP_METADATA = {
  NAME: "VaultFlow",
  VERSION: "0.2.0-alpha",
  CODENAME: "Aurora Alpha",
  YEAR: new Date().getFullYear(),
  COPYRIGHT: "VaultFlow 2026",
};

export const DEFAULT_ASSETS = [];

// Zero-Data: No default income
export const DEFAULT_INCOME = [];

// Zero-Data: No default funds
export const DEFAULT_SINKING_FUNDS = [];

// Default Budget Categories
export const DEFAULT_BUDGET_CATEGORIES: BudgetCategory[] = [
  {
    id: "groceries",
    name: "Spesa Alimentare",
    amount: 0,
    frequency: "WEEKLY",
    icon: "🛒",
  },
  {
    id: "entertainment",
    name: "Svago & Intrattenimento",
    amount: 0,
    frequency: "WEEKLY",
    icon: "🎬",
  },
  {
    id: "transport",
    name: "Carburante & Trasporti",
    amount: 0,
    frequency: "WEEKLY",
    icon: "🚗",
  },
  {
    id: "clothing",
    name: "Abbigliamento",
    amount: 0,
    frequency: "WEEKLY",
    icon: "👕",
  },
  {
    id: "dining",
    name: "Ristoranti & Bar",
    amount: 0,
    frequency: "WEEKLY",
    icon: "🍽️",
  },
  { id: "misc", name: "Varie", amount: 0, frequency: "WEEKLY", icon: "⚡" },
];

// Fund Templates for dropdown
// Fund Templates
export const FUND_TEMPLATES = {
  goal: {
    id: "goal",
    name: "Obiettivo Generico",
    icon: "Target",
    items: [
      {
        label: "Risparmio",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "MONTHLY" as const,
      },
    ],
  },
  goal_deadline: {
    id: "goal_deadline",
    name: "Obiettivo con Scadenza",
    icon: "Hourglass",
    description: "Calcolo automatico rata in base alla data.",
    items: [
      {
        label: "Risparmio",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "MONTHLY" as const,
      },
    ],
  },
  travel: {
    id: "travel",
    name: "Viaggio",
    icon: "Plane",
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
  // Keeping others as hidden/legacy or specific suggestions can be done,
  // but for the dropdown "Create from Template" these 3 are the key ones requests.
  car_deposit: {
    id: "car_deposit",
    name: "Anticipo Auto",
    icon: "Car",
    items: [
      {
        label: "Acconto",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "MONTHLY" as const,
      },
    ],
  },
  emergency: {
    id: "emergency",
    name: "Fondo Emergenze",
    icon: "Shield",
    items: [
      {
        label: "Emergenze",
        monthlyAllocation: 0,
        nominalAmount: 0,
        frequency: "MONTHLY" as const,
      },
    ],
  },
};

// Zero-Data: No default lifestyle costs
export const DEFAULT_LIFESTYLE = {
  subscriptions: [],
  budgetCategories: DEFAULT_BUDGET_CATEGORIES,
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
  currency: "EUR",
  incomeSources: [],
  assets: [],
  sinkingFunds: [],
  debts: [], // New field
  profile: {
    lifestyle: DEFAULT_LIFESTYLE,
    vehicles: [],
  } as any,
  strategies: DEFAULT_STRATEGIES, // Init with Default
  activeStrategyId: "inverse_atm",
  lastYearNetWorth: 0,
};

export const CURRENCIES = [
  { code: "EUR", symbol: "€", name: "Euro" },
  { code: "USD", symbol: "$", name: "US Dollar" },
  { code: "GBP", symbol: "£", name: "British Pound" },
  { code: "JPY", symbol: "¥", name: "Japanese Yen" },
  { code: "CHF", symbol: "Fr", name: "Swiss Franc" },
];
