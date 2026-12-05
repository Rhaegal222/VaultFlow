import { Frequency, AssetType } from "../../../core/domain/base";

// AssetType imported from base

export interface AssetInterestConfig {
  enabled: boolean;
  annualRate: number; // Net percentage (e.g. 3.5)
  isCompound: boolean;
  frequency?: Frequency;
}

// Type-specific config for AssetType.CRYPTO holdings, mirroring the backend's
// Asset.crypto_config JSON blob (coin_id/symbol/quantity/cost_basis).
export interface AssetCryptoConfig {
  coinId: string; // CoinGecko coin id, e.g. "bitcoin"
  symbol: string; // e.g. "BTC"
  quantity: number;
  costBasis: number; // Total amount originally paid, in EUR
}

export interface AssetAccount {
  id: string;
  name: string;
  type: AssetType;
  trackingEnabled: boolean;
  interestConfig: AssetInterestConfig;
  balance: number; // Current balance snapshot
  cryptoConfig?: AssetCryptoConfig; // Only set when type === AssetType.CRYPTO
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
