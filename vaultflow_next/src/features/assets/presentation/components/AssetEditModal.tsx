"use client";

import React, { useState, useEffect } from "react";
import { useTranslation } from "react-i18next";
import {
  X,
  Save,
  PiggyBank,
  Landmark,
  Wallet,
  TrendingUp,
  Bitcoin,
  Trash2,
  ClipboardList,
} from "lucide-react";
import { AssetType, Frequency } from "../../../../core/domain/base";
import {
  AssetAccount,
  AssetInterestConfig,
  AssetTypeLabels,
  AssetHistoryItem as Transaction,
} from "../../domain/types";
import { useAssets } from "../../application/useAssets";
import { ModalFooter, Button, Input, InputCurrency, Toggle } from "@/core/ui";
import { formatCurrency, normalizeToMonthly } from "@services/financeService";

interface AssetEditModalProps {
  isOpen: boolean;
  onClose: () => void;
  asset: AssetAccount | null;
}

const AssetEditModal: React.FC<AssetEditModalProps> = ({
  isOpen,
  onClose,
  asset,
}) => {
  const { t, i18n } = useTranslation();
  const { saveAsset, deleteAsset, recordTransaction, getAssetBalance } =
    useAssets();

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

  useEffect(() => {
    if (asset) {
      setName(asset.name);
      setType(asset.type);
      setInterestEnabled(asset.interestConfig?.enabled || false);
      setAnnualRate(asset.interestConfig?.annualRate || 0);
      setBalance(getAssetBalance(asset.id));
      setCoinId(asset.cryptoConfig?.coinId || "");
      setSymbol(asset.cryptoConfig?.symbol || "");
      setQuantity(asset.cryptoConfig?.quantity || 0);
      setCostBasis(asset.cryptoConfig?.costBasis || 0);
    }
  }, [asset, isOpen]);

  if (!isOpen || !asset) return null;

  const handleSave = () => {
    if (!name) return;

    // 1. Update Asset Configuration
    const updatedAsset: AssetAccount = {
      ...asset,
      name,
      type,
      interestConfig: {
        enabled: interestEnabled,
        annualRate: annualRate,
        isCompound: asset.interestConfig?.isCompound || false,
      },
      cryptoConfig:
        type === AssetType.CRYPTO && coinId
          ? {
              coinId: coinId.trim().toLowerCase(),
              symbol: symbol.trim().toUpperCase(),
              quantity,
              costBasis,
            }
          : undefined,
    };

    saveAsset(updatedAsset);

    // 2. Update Balance if changed (via SET transaction)
    const currentBalance = getAssetBalance(asset.id);
    if (balance !== currentBalance) {
      recordTransaction(asset.id, balance, "SET", t("assetModal.set_default"));
    }

    onClose();
  };

  const handleDelete = () => {
    if (confirm(t("common.delete") + "?")) {
      deleteAsset(asset.id);
      onClose();
    }
  };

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
            {t("defaults.edit_asset")}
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

          {/* Balance Override */}
          <div>
            <InputCurrency
              label={t("config.assets.balance_label")}
              value={balance}
              onChange={(val) => setBalance(val)}
            />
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
              <Input
                label={`${t("assets.rate")} (%)`}
                type="number"
                value={annualRate}
                onChange={(e) => setAnnualRate(parseFloat(e.target.value))}
                iconRight="%"
              />
            </div>
          )}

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
          onDelete={handleDelete}
          isEditing={true}
          isSaveDisabled={!name}
          themeColor="blue"
          summary={{
            leftLabel: t("assets.balance"),
            leftValue: formatCurrency(balance, i18n.language),
            rightLabel: interestEnabled ? t("assets.rate") : "",
            rightValue: interestEnabled ? `${annualRate}%` : "",
          }}
        />
      </div>
    </div>
  );
};

export default AssetEditModal;
