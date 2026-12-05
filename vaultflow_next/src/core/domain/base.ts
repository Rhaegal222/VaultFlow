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

export type MonthStatus = "OPEN" | "FINALIZED";
