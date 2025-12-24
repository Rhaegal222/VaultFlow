import React from "react";
import { useTranslation } from "react-i18next";
import {
  Plus,
  Target,
  Check,
  Car,
  PiggyBank,
  Plane,
  Shield,
  Calendar,
} from "lucide-react";
import { SinkingFund } from "../../../types";
import { formatCurrency } from "../../../services/financeService";
import { useFinance } from "../../../context/FinanceContext";
import ProgressBar from "../../ui/ProgressBar";
import Button from "../../ui/Button";

// Utility: Round to 2 decimals
const roundCurrency = (amount: number): number =>
  Math.round(amount * 100) / 100;

// Icon mapping
const ICON_MAP: Record<string, React.ReactNode> = {
  Car: <Car size={20} />,
  Plane: <Plane size={20} />,
  Shield: <Shield size={20} />,
  Target: <Target size={20} />,
  PiggyBank: <PiggyBank size={20} />,
};

interface FundBentoCardProps {
  fund: SinkingFund;
  currentBalance: number;
  onEdit?: (fund: SinkingFund) => void;
  onAllocate?: (fund: SinkingFund, amount: number, monthStr: string) => void;
}

/**
 * Bento-style Fund Card
 * Fixed layout, non-expandable, maximizes information density
 */
const FundBentoCard: React.FC<FundBentoCardProps> = ({
  fund,
  currentBalance,
  onEdit,
  onAllocate,
}) => {
  const { t, i18n } = useTranslation();
  const {
    configuration,
    recordAssetTransaction,
    addNotification,
    isMonthFinalized,
  } = useFinance();

  const totalAlloc = roundCurrency(
    fund.items.reduce((acc, i) => acc + (i.monthlyAllocation || 0), 0)
  );
  const targetAmount = roundCurrency(fund.targetAmount || 0);
  const balance = roundCurrency(currentBalance);
  const progressPercent =
    targetAmount > 0
      ? Math.min(100, Math.round((balance / targetAmount) * 100))
      : 0;

  // Allocation Logic
  const today = new Date();
  const currentRealMonthStr = `${today.getFullYear()}-${String(
    today.getMonth() + 1
  ).padStart(2, "0")}`;

  let nextAllocMonthStr = "";
  let canAllocate = false;

  if (fund.lastAllocated) {
    const [year, month] = fund.lastAllocated.split("-").map(Number);
    const nextDate = new Date(year, month, 1);
    const nextY = nextDate.getFullYear();
    const nextM = nextDate.getMonth() + 1;
    nextAllocMonthStr = `${nextY}-${String(nextM).padStart(2, "0")}`;
    canAllocate = nextAllocMonthStr <= currentRealMonthStr;
  } else {
    nextAllocMonthStr = currentRealMonthStr;
    canAllocate = true;
  }

  // Disable if month is finalized
  const isDisabled = isMonthFinalized || !canAllocate || totalAlloc <= 0;

  const handleAllocate = () => {
    if (isDisabled) return;

    const sourceAccountId =
      configuration.assets.find((a) => a.type === "LIQUIDITY")?.id ||
      configuration.assets[0]?.id;

    if (sourceAccountId && totalAlloc > 0) {
      recordAssetTransaction(
        sourceAccountId,
        totalAlloc,
        "TRANSFER",
        `${t("funds.allocate_monthly")}: ${fund.name}`,
        fund.linkedAssetId
      );

      addNotification(
        "MILESTONE",
        t("funds.allocation"),
        `${fund.name}: +${formatCurrency(totalAlloc, i18n.language)}`
      );
    }

    if (onAllocate) {
      onAllocate(fund, totalAlloc, nextAllocMonthStr);
    }
  };

  const icon = ICON_MAP[fund.icon || "Target"] || <Target size={20} />;

  return (
    <div
      className="bg-slate-900 border border-slate-800 rounded-2xl p-5 flex flex-col gap-4 hover:border-slate-700 transition-all cursor-pointer group"
      onClick={() => onEdit?.(fund)}
    >
      {/* Header */}
      <div className="flex items-start justify-between">
        <div className="flex items-center gap-3">
          <div className="p-2.5 rounded-xl bg-slate-800 text-emerald-500 group-hover:bg-emerald-500/10 transition-colors">
            {icon}
          </div>
          <div>
            <h4 className="font-bold text-white text-sm">{fund.name}</h4>
            <p className="text-[11px] text-slate-500">
              {fund.items.length} {t("fundModal.items_label") || "voci"}
            </p>
          </div>
        </div>

        {/* Circular Progress */}
        <ProgressBar
          value={balance}
          target={targetAmount}
          variant="circular"
          color="emerald"
          size="md"
          showLabel
        />
      </div>

      {/* Balance Info */}
      <div className="flex justify-between items-end">
        <div>
          <p className="text-[10px] uppercase font-bold text-slate-500 tracking-wider mb-1">
            {t("funds.current") || "Attuale"}
          </p>
          <p className="text-2xl font-mono font-bold text-white">
            {formatCurrency(balance, i18n.language)}
          </p>
        </div>
        <div className="text-right">
          <p className="text-[10px] uppercase font-bold text-slate-500 tracking-wider mb-1">
            {t("funds.target") || "Obiettivo"}
          </p>
          <p className="text-lg font-mono text-slate-400">
            {formatCurrency(targetAmount, i18n.language)}
          </p>
        </div>
      </div>

      {/* Allocate Button */}
      <div onClick={(e) => e.stopPropagation()}>
        <Button
          variant={canAllocate ? "primary" : "secondary"}
          size="md"
          fullWidth
          icon={canAllocate ? <Plus size={16} /> : <Check size={16} />}
          disabled={isDisabled}
          onClick={handleAllocate}
        >
          {canAllocate
            ? `${t("funds.allocate_monthly")} ${formatCurrency(
                totalAlloc,
                i18n.language
              )}`
            : t("funds.up_to_date")}
        </Button>
      </div>
    </div>
  );
};

export default FundBentoCard;
