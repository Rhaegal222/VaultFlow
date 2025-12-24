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
import {
  AssetAccount,
  AssetType,
  AssetInterestConfig,
  AssetTypeLabels,
  Transaction,
} from "../../domain/types";
import { useFinance } from "@context/FinanceContext";
import ModalFooter from "@/core/ui/ModalFooter";
import { Button } from "@/core/ui";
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
  const {
    updateConfiguration,
    recordAssetTransaction,
    configuration,
    financials,
  } = useFinance();

  const [name, setName] = useState("");
  const [type, setType] = useState<AssetType>(AssetType.LIQUIDITY);
  const [balance, setBalance] = useState(0);
  const [interestEnabled, setInterestEnabled] = useState(false);
  const [annualRate, setAnnualRate] = useState(0);

  useEffect(() => {
    if (asset) {
      setName(asset.name);
      setType(asset.type);
      setInterestEnabled(asset.interestConfig?.enabled || false);
      setAnnualRate(asset.interestConfig?.annualRate || 0);
      setBalance(financials.assetBalances[asset.id] || 0);
    }
  }, [asset, isOpen, financials.assetBalances]);

  if (!isOpen || !asset) return null;

  const handleSave = () => {
    if (!name) return;

    // 1. Update Configuration (Name, Type, Rate)
    const updatedAssets = configuration.assets.map((a) => {
      if (a.id === asset.id) {
        return {
          ...a,
          name,
          type,
          interestConfig: {
            enabled: interestEnabled,
            annualRate: annualRate,
            isCompound: a.interestConfig.isCompound, // Preserve
          },
        };
      }
      return a;
    });

    updateConfiguration({ assets: updatedAssets });

    // 2. Update Balance if changed (via SET transaction)
    const currentBalance = financials.assetBalances[asset.id] || 0;
    if (balance !== currentBalance) {
      // We use SET to override
      recordAssetTransaction(
        asset.id,
        balance,
        "SET",
        t("assetModal.set_default")
      );
    }

    onClose();
  };

  const handleDelete = () => {
    if (confirm(t("common.delete") + "?")) {
      const updatedAssets = configuration.assets.filter(
        (a) => a.id !== asset.id
      );
      updateConfiguration({ assets: updatedAssets });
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
            <label className="block text-xs uppercase font-bold text-slate-500 mb-2">
              {t("config.assets.name_label")}
            </label>
            <input
              value={name}
              onChange={(e) => setName(e.target.value)}
              className="w-full bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/50"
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
                  className={`p-2 rounded-lg border flex flex-col items-center gap-1 text-[10px] font-bold transition-all h-auto ${
                    type === tType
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
            <label className="block text-xs uppercase font-bold text-slate-500 mb-2">
              {t("config.assets.balance_label")}
            </label>
            <input
              type="number"
              value={balance}
              onChange={(e) => setBalance(parseFloat(e.target.value))}
              className="w-full bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-slate-900 dark:text-white font-mono text-right focus:outline-none focus:ring-2 focus:ring-blue-500/50"
            />
          </div>

          {/* Interest Toggle */}
          <div className="flex items-center justify-between p-3 bg-slate-800 rounded-lg">
            <span className="text-sm font-bold text-slate-300">
              Interessi Attivi
            </span>
            <button
              onClick={() => setInterestEnabled(!interestEnabled)}
              className={`w-10 h-5 rounded-full relative transition-colors ${
                interestEnabled ? "bg-emerald-500" : "bg-slate-600"
              }`}
            >
              <div
                className={`absolute top-1 w-3 h-3 bg-white rounded-full transition-all ${
                  interestEnabled ? "left-6" : "left-1"
                }`}
              />
            </button>
          </div>

          {interestEnabled && (
            <div>
              <label className="block text-xs uppercase font-bold text-slate-500 mb-2">
                {t("assets.rate")} (%)
              </label>
              <input
                type="number"
                value={annualRate}
                onChange={(e) => setAnnualRate(parseFloat(e.target.value))}
                className="w-full bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-slate-900 dark:text-white font-mono focus:outline-none focus:ring-2 focus:ring-blue-500/50"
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
