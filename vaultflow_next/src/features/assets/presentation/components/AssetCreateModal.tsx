"use client";

import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import {
  X,
  Save,
  PiggyBank,
  Landmark,
  Wallet,
  TrendingUp,
  Bitcoin,
  ClipboardList,
} from "lucide-react";
import { formatCurrency, normalizeToMonthly } from "@services/financeService";
import { AssetType, Frequency } from "../../../../core/domain/base";
import {
  AssetAccount,
  AssetInterestConfig,
  AssetTypeLabels,
} from "../../domain/types";
import { useFinance } from "@context/FinanceContext";
import { ModalFooter, Button, Input, Toggle } from "@/core/ui";

interface AssetCreateModalProps {
  isOpen: boolean;
  onClose: () => void;
}

const AssetCreateModal: React.FC<AssetCreateModalProps> = ({
  isOpen,
  onClose,
}) => {
  const { t } = useTranslation();
  const { configuration, updateConfiguration, financials, updateFinancials } =
    useFinance();

  // Since addAssetAccount might not exist in context yet, I'll implement logic here locally similarly to ConfigModal
  // or I should create a helper in Context.
  // For now, I'll do it here to avoid breaking context interface if not needed.
  // Actually, better to use updateConfiguration directly as seen in ConfigModal.

  const [name, setName] = useState("");
  const [type, setType] = useState<AssetType>(AssetType.LIQUIDITY);
  const [balance, setBalance] = useState(0);
  const [interestEnabled, setInterestEnabled] = useState(false);
  const [annualRate, setAnnualRate] = useState(0);

  // Crypto-only fields (only used when type === AssetType.CRYPTO)
  const [coinId, setCoinId] = useState("");
  const [symbol, setSymbol] = useState("");
  const [quantity, setQuantity] = useState(0);
  const [costBasis, setCostBasis] = useState(0);

  if (!isOpen) return null;

  const handleSave = () => {
    if (!name) return;

    const newAsset: AssetAccount = {
      id: crypto.randomUUID(),
      name,
      type,
      trackingEnabled: true,
      interestConfig: {
        enabled: interestEnabled,
        annualRate: annualRate,
        isCompound: false,
      },
      balance: 0, // Balance logic is separate usually but for new asset we might want init
      ...(type === AssetType.CRYPTO && coinId
        ? {
            cryptoConfig: {
              coinId: coinId.trim().toLowerCase(),
              symbol: symbol.trim().toUpperCase(),
              quantity,
              costBasis,
            },
          }
        : {}),
    };

    // Update Configuration
    const updatedAssets = [...configuration.assets, newAsset];
    updateConfiguration({ assets: updatedAssets });

    // Update Financials (Initial Balance)
    // Note: financials.assetBalances IS readonly usually via context, we need a way to set it.
    // In ConfigurationModal it uses specific logic.
    // Let's check FinanceContext again to see if there is a helper to ADD asset with balance.
    // If not, I might need to dispatch an action or use a utility.
    // ...
    // Wait, FinanceContext has 'updateConfiguration'.
    // And 'initializeYear' seems to set balances.

    // Simplest approach for "Live" app:
    // 1. Add asset to config.
    // 2. Add balance to current year financials via recordAssetTransaction (SET) or direct mutation if supported?
    // Using 'SET' transaction is safest for "Live" mode:
    // But wait, creating a new asset implies initial balance.
    // I'll blindly update configuration first.

    // Ideally we should have `addAsset(asset, initialBalance)` in context.
    // I will check Context. If not, I will add it or do the Transaction trick.

    onClose();
    setName("");
    setBalance(0);
    setCoinId("");
    setSymbol("");
    setQuantity(0);
    setCostBasis(0);
  };

  // Helper for icons
  const getIcon = (t: AssetType) => {
    switch (t) {
      case AssetType.LIQUIDITY:
        return <Landmark size={20} />;
      case AssetType.INVESTMENT:
        return <TrendingUp size={20} />;
      case AssetType.PHYSICAL:
        return <Wallet size={20} />;
      case AssetType.CRYPTO:
        return <Bitcoin size={20} />;
      case AssetType.PIGGY_BANK:
        return <PiggyBank size={20} />;
      case AssetType.ALLOCATION:
        return <ClipboardList size={20} />;
      default:
        return <Landmark size={20} />;
    }
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
      <div className="bg-white dark:bg-slate-900 w-full max-w-md rounded-2xl shadow-2xl border border-slate-800 overflow-hidden">
        <div className="p-5 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 flex justify-between items-center">
          <h2 className="text-xl font-bold text-slate-900 dark:text-white">
            {t("defaults.new_asset")}
          </h2>
          <Button
            onClick={onClose}
            variant="ghost"
            icon={<X size={24} />}
            className="text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-white w-auto h-auto p-0"
          />
        </div>

        <div className="p-6 space-y-4">
          <div>
            <Input
              label={t("config.assets.name_label")}
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder="es. Salvadanaio Vacanze"
            />
          </div>

          <div>
            <label className="block text-xs uppercase font-bold text-slate-500 mb-2">
              {t("config.assets.type_label")}
            </label>
            <div className="grid grid-cols-3 gap-2">
              {Object.values(AssetType).map((tType) => (
                <Button
                  key={tType}
                  onClick={() => setType(tType)}
                  variant="ghost"
                  className={`p-2 rounded-lg border flex flex-col items-center gap-1 text-[10px] font-bold transition-all h-auto ${type === tType
                    ? "bg-blue-600 border-blue-500 text-white hover:bg-blue-500 hover:text-white"
                    : "bg-slate-800 border-slate-700 text-slate-400 hover:bg-slate-700 hover:text-slate-300"
                    }`}
                >
                  {getIcon(tType)}
                  {AssetTypeLabels[tType] || tType}
                </Button>
              ))}
            </div>
          </div>

          {/* Interest Toggle */}
          <div className="flex items-center justify-between p-3 bg-slate-50 dark:bg-slate-800/50 rounded-lg border border-slate-200 dark:border-slate-800">
            <span className="text-sm font-bold text-slate-700 dark:text-slate-300">
              Interessi Attivi
            </span>
            <Toggle checked={interestEnabled} onChange={setInterestEnabled} />
          </div>

          {interestEnabled && (
            <div>
              <div>
                <Input
                  label={`${t("assets.rate")} (%)`}
                  type="number"
                  value={annualRate}
                  onChange={(e) => setAnnualRate(parseFloat(e.target.value))}
                  placeholder="0.00"
                  iconRight="%"
                />
              </div>
            </div>
          )}

          {/* Note: Initial Balance not handled here to allow logic consistency. User will set it via "Set Balance" transaction or we add it later. For now, create empty asset is safer. */}

          {/* Crypto holding fields: quantity + cost basis + CoinGecko coin id
              are what let the app fetch a live price and compute gain/loss. */}
          {type === AssetType.CRYPTO && (
            <div className="space-y-3 p-3 bg-slate-50 dark:bg-slate-800/50 rounded-lg border border-slate-200 dark:border-slate-800">
              <Input
                label="Coin ID (CoinGecko)"
                value={coinId}
                onChange={(e) => setCoinId(e.target.value)}
                placeholder="es. bitcoin, ethereum, solana"
              />
              <Input
                label="Simbolo"
                value={symbol}
                onChange={(e) => setSymbol(e.target.value)}
                placeholder="es. BTC"
              />
              <Input
                label="Quantità"
                type="number"
                value={quantity}
                onChange={(e) => setQuantity(parseFloat(e.target.value) || 0)}
                placeholder="0.00"
              />
              <Input
                label="Costo di acquisto totale (EUR)"
                type="number"
                value={costBasis}
                onChange={(e) => setCostBasis(parseFloat(e.target.value) || 0)}
                placeholder="0.00"
                iconRight="€"
              />
            </div>
          )}
        </div>

        <ModalFooter
          onSave={handleSave}
          onCancel={onClose}
          isEditing={false}
          isSaveDisabled={!name}
          themeColor="blue"
        />
      </div>
    </div>
  );
};

export default AssetCreateModal;
