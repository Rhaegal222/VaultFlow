"use client";

import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import {
  ChevronDown,
  ChevronRight,
  Target,
  Edit2,
  Trash2,
  Plus,
  ArrowRight,
  PiggyBank,
  Check,
} from "lucide-react";
import { useNavigate } from "@/core/routing";
import { useFunds } from "../../application/useFunds";
import { SinkingFund } from "../../domain/types";
import { formatCurrency } from "../../../../shared/utils";
import ProgressBar from "../../../../core/ui/ProgressBar";
import Button from "../../../../core/ui/Button";

// Import feature translations
import { it } from "../../locales/it";
import { en } from "../../locales/en";
import i18n from "../../../../core/i18n";

// Load translations
if (!i18n.hasResourceBundle("it", "funds")) {
  i18n.addResourceBundle("it", "translation", { funds: it }, true, true);
}
if (!i18n.hasResourceBundle("en", "funds")) {
  i18n.addResourceBundle("en", "translation", { funds: en }, true, true);
}

// Utility: Round to 2 decimals
const roundCurrency = (amount: number): number =>
  Math.round(amount * 100) / 100;

interface FundCardProps {
  fund: SinkingFund;
  currentBalance: number;
  onEdit?: (fund: SinkingFund) => void;
  onDelete?: (fundId: string) => void;
  readOnly?: boolean;
}

const FundCard: React.FC<FundCardProps> = ({
  fund,
  currentBalance,
  onEdit,
  onDelete,
  readOnly = false,
}) => {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const { allocateMonthly, getFundStatus, calculateFundTotalAllocation } =
    useFunds();
  const [expanded, setExpanded] = useState(false);

  // Derived Values
  const totalAlloc = roundCurrency(calculateFundTotalAllocation(fund));
  const targetAmount = roundCurrency(fund.targetAmount || 0);
  const balance = roundCurrency(currentBalance);

  // Status Check
  const status = getFundStatus(fund);
  const { canAllocate, nextAllocMonthStr } = status;

  // Determining label
  let allocLabel = t("funds.allocate_monthly");
  if (!status.isUpToDate && status.canAllocate) {
    // Format next month
    const [y, m] = nextAllocMonthStr.split("-").map(Number);
    const date = new Date(y, m - 1); // JS Month is 0-indexed
    const monthName = date.toLocaleString(i18n.language, { month: "long" });
    allocLabel = `${t("funds.allocate_monthly")} (${monthName} ${y})`;
  } else {
    allocLabel = t("funds.up_to_date");
  }

  const onAllocateClick = () => {
    allocateMonthly(fund, totalAlloc, nextAllocMonthStr);
  };

  const handleCardClick = () => {
    if (readOnly) {
      navigate("/funds");
    } else {
      setExpanded(!expanded);
    }
  };

  return (
    <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden transition-all group">
      <div
        className="p-4 flex items-center gap-4 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/50"
        onClick={handleCardClick}
      >
        {/* Icon */}
        <div
          className={`p-2.5 rounded-xl ${
            expanded || readOnly
              ? "bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600"
              : "bg-slate-100 dark:bg-slate-800 text-slate-500"
          }`}
        >
          {readOnly ? (
            <ArrowRight size={20} />
          ) : expanded ? (
            <ChevronDown size={20} />
          ) : (
            <PiggyBank size={20} />
          )}
        </div>

        {/* Title & Target */}
        <div className="flex-1 min-w-0">
          <h4 className="font-bold text-slate-800 dark:text-white truncate">
            {fund.name}
          </h4>
          <div className="flex items-center gap-2 text-xs text-slate-500">
            <Target size={12} />
            {t("funds.target")}: {formatCurrency(targetAmount, i18n.language)}
          </div>
        </div>

        {/* Values */}
        <div className="text-right shrink-0">
          <p className="text-xl font-bold font-mono text-slate-900 dark:text-white">
            {formatCurrency(balance, i18n.language)}
          </p>
          <p className="text-xs text-emerald-500 font-bold">
            +{formatCurrency(totalAlloc, i18n.language)}{" "}
            <span className="text-slate-400 font-normal">
              /{t("funds.monthly") || "mese"}
            </span>
          </p>
        </div>

        {/* Expand Icon */}
        {!readOnly && (
          <div className="text-slate-400 dark:text-slate-500">
            {expanded ? <ChevronDown size={20} /> : <ChevronRight size={20} />}
          </div>
        )}
      </div>

      {/* Progress Bar */}
      {targetAmount > 0 && (
        <div className="px-4 pb-3">
          <ProgressBar
            value={balance}
            target={targetAmount}
            showLabel
            showValues
            color="emerald"
            size="sm"
          />
        </div>
      )}

      {/* Expanded Content */}
      {expanded && !readOnly && (
        <div className="px-4 pb-4 bg-slate-50 dark:bg-slate-950/50 border-t border-slate-200 dark:border-slate-800">
          <div className="pt-3 space-y-2">
            <p className="text-[10px] uppercase font-bold text-slate-400 tracking-wider">
              {t("funds.allocation")}
            </p>
            {fund.items.length === 0 && (
              <p className="text-sm text-slate-400 italic">
                {t("fundEditModal.no_items", "No items")}
              </p>
            )}
            {fund.items.map((item) => {
              const monthly = roundCurrency(item.monthlyAllocation);
              const annual = roundCurrency(monthly * 12);
              return (
                <div
                  key={item.id}
                  className="flex justify-between text-sm py-1"
                >
                  <span className="text-slate-600 dark:text-slate-400 flex items-center gap-2">
                    <span className="w-1.5 h-1.5 rounded-full bg-slate-300 dark:bg-slate-700" />
                    {item.label}
                  </span>
                  <div className="flex gap-4 font-mono font-medium">
                    <span className="text-slate-800 dark:text-slate-200">
                      {formatCurrency(monthly, i18n.language)}
                      <span className="text-[10px] text-slate-400 ml-1">
                        /{t("common.month", "mese")}
                      </span>
                    </span>
                    <span className="text-slate-500 dark:text-slate-400">
                      {formatCurrency(annual, i18n.language)}
                      <span className="text-[10px] text-slate-400 ml-1">
                        /{t("common.year", "anno")}
                      </span>
                    </span>
                  </div>
                </div>
              );
            })}
          </div>

          {/* Allocate Button */}
          <div className="mt-3 pt-3 border-t border-slate-200 dark:border-slate-800">
            <Button
              onClick={onAllocateClick}
              disabled={!canAllocate || totalAlloc <= 0}
              variant="ghost"
              className="w-full py-3 bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 rounded-xl font-bold text-sm hover:bg-emerald-200 dark:hover:bg-emerald-900/50 transition-colors flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed h-auto"
              title={!canAllocate ? t("funds.future_date_warning") : ""}
            >
              {canAllocate ? (
                <>
                  <Plus size={16} /> {allocLabel} (+
                  {formatCurrency(totalAlloc, i18n.language)})
                </>
              ) : (
                <>
                  <Check size={16} /> {allocLabel}
                </>
              )}
            </Button>
          </div>

          {/* Edit/Delete actions */}
          <div className="mt-3 flex gap-2">
            <Button
              onClick={() => onEdit && onEdit(fund)}
              variant="ghost"
              className="flex-1 py-2 bg-blue-100 dark:bg-blue-900/30 text-blue-600 rounded-lg text-sm font-bold hover:bg-blue-200 dark:hover:bg-blue-900/50 transition-colors flex items-center justify-center gap-2 h-auto"
            >
              <Edit2 size={14} /> {t("common.edit", "Modifica")}
            </Button>
            <Button
              onClick={() => {
                const confirmMsg = t(
                  "fundEditModal.confirm_delete",
                  "Eliminare il fondo?"
                );
                if (onDelete && confirm(confirmMsg)) {
                  onDelete(fund.id);
                }
              }}
              variant="ghost"
              className="py-2 px-4 bg-rose-100 dark:bg-rose-900/30 text-rose-600 rounded-lg text-sm font-bold hover:bg-rose-200 dark:hover:bg-rose-900/50 transition-colors h-auto w-auto"
            >
              <Trash2 size={14} />
            </Button>
          </div>
        </div>
      )}
    </div>
  );
};

export default FundCard;
