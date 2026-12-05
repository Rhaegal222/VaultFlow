"use client";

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
  Check,
} from "lucide-react";
import { useTranslation } from "react-i18next";
import { IncomeSource } from "../../domain/types";
import { AssetType } from "../../../../core/domain/base";
import Card from "../../../../core/ui/Card";
import { formatCurrency, PRIVACY_MASK } from "../../../../shared/utils";
import { useIncome } from "../../application/useIncome";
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

import { usePrivacy } from "../../../../context/PrivacyContext";

const IncomeCard: React.FC<IncomeCardProps> = ({ income, onEdit }) => {
  const { t, i18n } = useTranslation();
  const { assets } = useIncome();
  const { markIncomeReceived, activeYear, viewMonth } = useFinance();
  const { isPrivacyMode } = usePrivacy();

  // Check if this income is received for current month
  const monthKey = `${activeYear}-${String(viewMonth + 1).padStart(2, "0")}`;
  const isReceivedThisMonth = income.monthlyReceipts?.[monthKey] !== undefined;
  const receiptDate = income.monthlyReceipts?.[monthKey];

  const linkedAsset = income.depositAssetId
    ? assets.find((a) => a.id === income.depositAssetId)
    : undefined;

  // Real vs Expected Calculation
  const realAmount = income.monthlyAmounts?.[monthKey];

  let currentExpected = income.expectedAmount;
  let isBonusMonth = false;

  // Bonus Calculation (13th/14th)
  if (viewMonth === 11 && income.hasThirteenthMonth) {
    currentExpected += income.expectedAmount;
    isBonusMonth = true;
  }
  if (viewMonth === 5 && income.hasFourteenthMonth) {
    currentExpected += income.expectedAmount;
    isBonusMonth = true;
  }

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

  const handleToggleReceived = (e: React.MouseEvent) => {
    e.stopPropagation();
    if (isReceivedThisMonth) {
      // If unchecking, just remove it
      markIncomeReceived(income.id, false);
    } else {
      // If checking, ask for date or default to today
      // For now, default to today, but user can edit via badge
      markIncomeReceived(income.id, true);
    }
  };

  const handleDateEdit = (e: React.MouseEvent) => {
    e.stopPropagation();
    if (!receiptDate) return;

    // Simplest approach for now: use prompt.
    // In future this should be a proper DatePicker popover.
    const newDate = window.prompt(
      t("income.edit_date_prompt", "Inserisci data ricezione (YYYY-MM-DD):"),
      receiptDate
    );
    if (newDate) {
      // Validate date format simply
      if (/^\d{4}-\d{2}-\d{2}$/.test(newDate)) {
        markIncomeReceived(income.id, true, newDate);
      } else {
        alert(t("income.invalid_date", "Formato data non valido"));
      }
    }
  };

  const hasMiddleSection = linkedAsset || income.arrivalConfig;

  // Get the icon for the linked asset based on its type
  const AssetIcon = linkedAsset ? getAssetIcon(linkedAsset.type) : Landmark;

  return (
    <Card
      onClick={onEdit}
      className={`flex flex-col md:flex-row items-center gap-6 relative cursor-pointer hover:border-emerald-500/50 hover:shadow-lg transition-all ${isReceivedThisMonth
          ? "border-emerald-500/30 bg-emerald-50/50 dark:bg-emerald-900/10"
          : ""
        }`}
    >
      {/* Received Checkbox */}
      <button
        onClick={handleToggleReceived}
        className={`w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-all ${isReceivedThisMonth
            ? "bg-emerald-500 text-white"
            : "bg-slate-100 dark:bg-slate-800 text-slate-400 hover:bg-emerald-100 dark:hover:bg-emerald-900/30 hover:text-emerald-500"
          }`}
        title={
          isReceivedThisMonth
            ? t("income.mark_not_received", "Segna come non ricevuto")
            : t("income.mark_received", "Segna come ricevuto")
        }
      >
        <Check size={20} />
      </button>

      {/* Main Icon */}
      <div className="p-4 rounded-2xl bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 shrink-0">
        <Wallet size={20} />
      </div>

      {/* Main Info */}
      <div className="flex-1 text-center md:text-left">
        <h3 className="font-bold text-lg text-slate-800 dark:text-white flex items-center gap-2 justify-center md:justify-start">
          {income.label}
          {income.hasThirteenthMonth && viewMonth === 11 && (
            <span
              className="text-[10px] amber-900/30 text-amber-600 dark:text-amber-500 font-bold"
              title="Include Tredicesima"
            >
              13
            </span>
          )}
          {income.hasFourteenthMonth && viewMonth === 5 && (
            <span
              className="text-[10px] amber-900/30 text-amber-600 dark:text-amber-500 font-bold"
              title="Include Quattordicesima"
            >
              14
            </span>
          )}
        </h3>
        <div className="flex items-center gap-2 justify-center md:justify-start">
          <span className="text-xs font-bold uppercase tracking-wider text-slate-400">
            {income.frequency === "MONTHLY"
              ? t("frequency.monthly", "Mensile")
              : t("frequency.annual", "Annuale")}
          </span>
          {isReceivedThisMonth && receiptDate && (
            <span
              onClick={handleDateEdit}
              title={t(
                "income.click_to_edit_date",
                "Clicca per modificare la data"
              )}
              className="text-xs px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-900/50 text-emerald-600 dark:text-emerald-400 font-medium cursor-pointer hover:bg-emerald-200 dark:hover:bg-emerald-900/70"
            >
              {t("income.received", "Ricevuto")}{" "}
              {new Date(receiptDate).toLocaleDateString(i18n.language)}
            </span>
          )}
        </div>
        {income.frequency === "ANNUAL" && (
          <span className="text-xs text-slate-400 ml-1">
            (
            {isPrivacyMode
              ? PRIVACY_MASK
              : formatCurrency(income.expectedAmount / 12, i18n.language)}
            /{t("frequency.month_short", "mese")})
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
          {realAmount !== undefined && realAmount > 0 ? (
            <>
              <p className="text-xs text-emerald-600 dark:text-emerald-400 uppercase font-bold mb-0.5">
                {t("income.real", "Reale")}
              </p>
              <p className="text-2xl font-mono font-bold text-emerald-600 dark:text-emerald-400 tracking-tight leading-none">
                {isPrivacyMode
                  ? PRIVACY_MASK
                  : formatCurrency(realAmount, i18n.language)}
              </p>
              <p className="text-[10px] text-slate-400 mt-1">
                {t("income.expected_short", "Prev")}:{" "}
                {isPrivacyMode
                  ? PRIVACY_MASK
                  : formatCurrency(currentExpected, i18n.language)}
              </p>
            </>
          ) : (
            <>
              <p className="text-xs text-slate-500 uppercase font-bold mb-1">
                {isBonusMonth ? "Stima (Bonus)" : t("income.expected")}
              </p>
              <p
                className={`text-2xl font-mono font-bold tracking-tight leading-none ${isBonusMonth
                    ? "text-amber-600 dark:text-amber-500"
                    : "text-slate-900 dark:text-white"
                  }`}
              >
                {isPrivacyMode
                  ? PRIVACY_MASK
                  : formatCurrency(currentExpected, i18n.language)}
              </p>
            </>
          )}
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
