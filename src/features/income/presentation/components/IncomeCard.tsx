import React from "react";
import {
  Wallet,
  Settings,
  Calendar,
  Landmark,
  TrendingUp,
  PiggyBank,
  Bitcoin,
  ClipboardList,
} from "lucide-react";
import { useTranslation } from "react-i18next";
import { IncomeSource, AssetType } from "../../../../types";
import Card from "../../../../core/ui/Card";
import { formatCurrency } from "../../../../services/financeService";
import { useFinance } from "../../../../context/FinanceContext";

interface IncomeCardProps {
  income: IncomeSource;
  onEdit: () => void;
}

/**
 * Get the appropriate icon component based on asset type
 */
const getAssetIcon = (type: AssetType) => {
  switch (type) {
    case AssetType.LIQUIDITY:
      return Landmark;
    case AssetType.INVESTMENT:
      return TrendingUp;
    case AssetType.PHYSICAL:
      return Wallet;
    case AssetType.PIGGY_BANK:
      return PiggyBank;
    case AssetType.CRYPTO:
      return Bitcoin;
    case AssetType.ALLOCATION:
      return ClipboardList;
    default:
      return Landmark;
  }
};

const IncomeCard: React.FC<IncomeCardProps> = ({ income, onEdit }) => {
  const { t, i18n } = useTranslation();
  const { configuration } = useFinance();

  const linkedAsset = income.depositAssetId
    ? configuration.assets.find((a) => a.id === income.depositAssetId)
    : undefined;

  const getArrivalText = () => {
    if (!income.arrivalConfig) return t("income.no_arrival");
    if (income.arrivalConfig.type === "fixed_date") {
      return `${t("common.day", "Giorno")} ${income.arrivalConfig.dayStart}`;
    }
    return `${t("common.from", "Dal")} ${income.arrivalConfig.dayStart} ${t(
      "common.to",
      "al"
    )} ${income.arrivalConfig.dayEnd}`;
  };

  const hasMiddleSection = linkedAsset || income.arrivalConfig;

  // Get the icon for the linked asset based on its type
  const AssetIcon = linkedAsset ? getAssetIcon(linkedAsset.type) : Landmark;

  return (
    <Card
      onClick={onEdit}
      className="flex flex-col md:flex-row items-center gap-6 relative cursor-pointer hover:border-emerald-500/50 hover:shadow-lg transition-all"
    >
      {/* Icon */}
      <div className="p-4 rounded-2xl bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 shrink-0">
        <Wallet size={20} />
      </div>

      {/* Main Info */}
      <div className="flex-1 text-center md:text-left">
        <h3 className="font-bold text-lg text-slate-800 dark:text-white">
          {income.label}
        </h3>
        <span className="text-xs font-bold uppercase tracking-wider text-slate-400">
          {income.frequency === "MONTHLY"
            ? t("frequency.monthly", "Mensile")
            : t("frequency.annual", "Annuale")}
        </span>
        {income.frequency === "ANNUAL" && (
          <span className="text-xs text-slate-400 ml-1">
            ({formatCurrency(income.expectedAmount / 12, i18n.language)}/
            {t("frequency.month_short", "mese")})
          </span>
        )}
      </div>

      {/* Middle Section: Arrival & Asset Info */}
      {hasMiddleSection && (
        <div className="hidden md:flex items-center gap-6 border-l border-slate-200 dark:border-slate-800 pl-6">
          {/* Arrival Block */}
          {income.arrivalConfig && (
            <div className="text-right">
              <p className="text-[10px] text-slate-500 uppercase font-bold mb-0.5">
                {t("income.arrival_label")}
              </p>
              <div className="text-sm font-bold text-slate-700 dark:text-slate-300 flex items-center justify-end gap-1.5">
                <Calendar size={14} className="text-slate-400" />
                {income.arrivalConfig.type === "fixed_date" ||
                !income.arrivalConfig.dayEnd ||
                income.arrivalConfig.dayEnd === income.arrivalConfig.dayStart
                  ? `${income.arrivalConfig.dayStart}`
                  : `${income.arrivalConfig.dayStart}-${income.arrivalConfig.dayEnd}`}
              </div>
            </div>
          )}

          {/* Asset Block */}
          {linkedAsset && (
            <div className="text-right">
              <p className="text-[10px] text-slate-500 uppercase font-bold mb-0.5">
                {t("income.deposit_to")}
              </p>
              <div className="text-sm font-bold text-emerald-600 dark:text-emerald-400 flex items-center justify-end gap-1.5">
                <AssetIcon size={14} />
                <span className="truncate max-w-[100px]">
                  {linkedAsset.name}
                </span>
              </div>
            </div>
          )}
        </div>
      )}

      {/* Right Section: Amount & Settings */}
      <div className="flex items-center gap-4 pl-4 border-l border-slate-200 dark:border-slate-800 w-full md:w-auto justify-between md:justify-end">
        <div className="text-right min-w-[120px]">
          <p className="text-xs text-slate-500 uppercase font-bold mb-1">
            {t("income.expected")}
          </p>
          <p className="text-2xl font-mono font-bold text-slate-900 dark:text-white tracking-tight leading-none">
            {formatCurrency(income.expectedAmount, i18n.language)}
          </p>
        </div>

        {/* Settings Button */}
        <button
          onClick={(e) => {
            e.stopPropagation();
            onEdit();
          }}
          className="p-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 bg-slate-100 dark:bg-slate-800 rounded-lg transition-colors ml-2"
        >
          <Settings size={20} />
        </button>
      </div>
    </Card>
  );
};

export default IncomeCard;
