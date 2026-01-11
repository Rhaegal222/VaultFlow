import { Frequency, AssetType } from "../../../core/domain/base";

// AssetType imported from base

export interface AssetInterestConfig {
  enabled: boolean;
  annualRate: number; // Net percentage (e.g. 3.5)
  isCompound: boolean;
  frequency?: Frequency;
}

export interface AssetAccount {
  id: string;
  name: string;
  type: AssetType;
  trackingEnabled: boolean;
  interestConfig: AssetInterestConfig;
  balance: number; // Current balance snapshot
}

// Renamed to avoid overlap with global Transaction
export interface AssetHistoryItem {
  id: string;
  date: string;
  amount: number;
  description: string;
  type: "INCOME" | "EXPENSE" | "TRANSFER" | "SET";
  category: string;
  fromAssetId?: string;
  toAssetId?: string;
}

export const AssetTypeLabels: Record<AssetType, string> = {
  [AssetType.LIQUIDITY]: "Liquidità",
  [AssetType.INVESTMENT]: "Investimento",
  [AssetType.PHYSICAL]: "Fisico",
  [AssetType.CRYPTO]: "Criptovaluta",
  [AssetType.PIGGY_BANK]: "Salvadanaio",
  [AssetType.ALLOCATION]: "Accantonamento",
};
