"use client";

import React from "react";
import {
  Plus,
  Trash2,
  Landmark,
  TrendingUp,
  Wallet,
  Bitcoin,
  Layers,
} from "lucide-react";
import { AssetAccount, AssetType } from "../../../types";
import {
  Button,
  Input,
  Select,
  InputCurrency,
  InfoBox,
  EmptyState,
} from "../../../core/ui";
import { useTranslation } from "react-i18next";

interface StepAssetsProps {
  assets: AssetAccount[];
  balances: Record<string, number>;
  onUpdateAssets: (assets: AssetAccount[]) => void;
  onUpdateBalances: (balances: Record<string, number>) => void;
}

const ASSET_TYPE_OPTIONS = [
  { value: AssetType.LIQUIDITY, label: "Liquidità" },
  { value: AssetType.INVESTMENT, label: "Investimento" },
  { value: AssetType.PHYSICAL, label: "Fisico" },
  { value: AssetType.CRYPTO, label: "Crypto" },
  { value: AssetType.ALLOCATION, label: "Accantonamento" },
];

export const StepAssets: React.FC<StepAssetsProps> = ({
  assets,
  balances,
  onUpdateAssets,
  onUpdateBalances,
}) => {
  const { t } = useTranslation();

  const addAsset = () => {
    const newAsset: AssetAccount = {
      id: crypto.randomUUID(),
      name: t("defaults.new_asset", "Nuovo Asset"),
      type: AssetType.LIQUIDITY,
      trackingEnabled: true,
      interestConfig: { enabled: false, annualRate: 0, isCompound: false },
      balance: 0,
    };
    onUpdateAssets([...assets, newAsset]);
    onUpdateBalances({ ...balances, [newAsset.id]: 0 });
  };

  const removeAsset = (id: string) => {
    onUpdateAssets(assets.filter((a) => a.id !== id));
    const newBals = { ...balances };
    delete newBals[id];
    onUpdateBalances(newBals);
  };

  const updateAsset = (id: string, field: keyof AssetAccount, value: any) => {
    onUpdateAssets(
      assets.map((a) => (a.id === id ? { ...a, [field]: value } : a))
    );
  };

  const getAssetIcon = (type: AssetType) => {
    switch (type) {
      case AssetType.INVESTMENT:
        return <TrendingUp size={20} className="text-emerald-500" />;
      case AssetType.PHYSICAL:
        return <Wallet size={20} className="text-amber-500" />;
      case AssetType.CRYPTO:
        return <Bitcoin size={20} className="text-orange-500" />;
      case AssetType.ALLOCATION:
        return <Layers size={20} className="text-purple-500" />;
      default:
        return <Landmark size={20} className="text-blue-500" />;
    }
  };

  return (
    <div className="space-y-6 animate-in slide-in-from-right-4 fade-in duration-300">
      {/* Header */}
      <div className="flex justify-between items-center">
        <div>
          <h3 className="text-lg font-bold text-slate-800 dark:text-white">
            {t("config.assets.title", "I tuoi Asset")}
          </h3>
          <p className="text-sm text-slate-500 dark:text-slate-400">
            {t("config.assets.subtitle", "Conti, investimenti e patrimonio")}
          </p>
        </div>
        <Button
          onClick={addAsset}
          variant="primary"
          size="sm"
          icon={<Plus size={16} />}
          className="bg-emerald-600 hover:bg-emerald-500"
        >
          {t("config.assets.add", "Aggiungi")}
        </Button>
      </div>

      <InfoBox>
        {t(
          "config.assets.info",
          "Definisci i tuoi conti e asset. Il saldo iniziale verrà usato per calcolare il patrimonio netto."
        )}
      </InfoBox>

      {/* Empty State */}
      {assets.length === 0 && (
        <EmptyState
          message={t(
            "config.assets.empty",
            "Nessun asset configurato. Aggiungine uno per iniziare."
          )}
        />
      )}

      {/* Asset Cards */}
      <div className="space-y-4">
        {assets.map((asset) => (
          <div
            key={asset.id}
            className="bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 flex flex-col lg:flex-row gap-4 items-start lg:items-end"
          >
            {/* Icon */}
            <div className="hidden lg:flex w-12 h-12 rounded-xl bg-slate-100 dark:bg-slate-800 items-center justify-center shrink-0">
              {getAssetIcon(asset.type)}
            </div>

            {/* Name */}
            <div className="flex-1 w-full">
              <Input
                label={t("config.assets.name_label", "Nome Asset")}
                value={asset.name}
                onChange={(e) => updateAsset(asset.id, "name", e.target.value)}
                placeholder="es. Conto Principale"
              />
            </div>

            {/* Type */}
            <div className="w-full lg:w-48">
              <Select
                label={t("config.assets.type_label", "Tipo")}
                value={asset.type}
                onChange={(e) =>
                  updateAsset(asset.id, "type", e.target.value as AssetType)
                }
                options={ASSET_TYPE_OPTIONS}
              />
            </div>

            {/* Balance */}
            <div className="w-full lg:w-36">
              <InputCurrency
                label={t("config.assets.balance_label", "Saldo Attuale")}
                value={balances[asset.id] || 0}
                onChange={(v) =>
                  onUpdateBalances({
                    ...balances,
                    [asset.id]: v,
                  })
                }
              />
            </div>

            {/* Delete Button */}
            <Button
              onClick={() => removeAsset(asset.id)}
              variant="ghost"
              icon={<Trash2 size={18} />}
              className="text-slate-400 hover:text-rose-500 hover:bg-rose-900/20 h-10 w-10 p-0 shrink-0"
            />
          </div>
        ))}
      </div>
    </div>
  );
};
