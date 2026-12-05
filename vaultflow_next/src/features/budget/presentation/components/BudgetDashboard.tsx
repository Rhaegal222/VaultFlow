"use client";

import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import { Wallet, PiggyBank, Receipt, Coins, Settings } from "lucide-react";
import { formatCurrency } from "../../../../shared/utils";
import { FeatureHeader, Button } from "../../../../core/ui";
import i18n from "../../../../core/i18n";
import { useBudget } from "../../application/useBudget";
import { usePrivacy } from "@context/PrivacyContext";
import VariableCostsCard from "./VariableCostsCard";
import FixedCostsCard from "./FixedCostsCard";
import BudgetConfigModal from "./BudgetConfigModal";

// Load feature translations
import { it } from "../../locales/it";
import { en } from "../../locales/en";
if (!i18n.hasResourceBundle("it", "budget"))
  i18n.addResourceBundle("it", "translation", { budget: it }, true, true);
if (!i18n.hasResourceBundle("en", "budget"))
  i18n.addResourceBundle("en", "translation", { budget: en }, true, true);

const BudgetDashboard = () => {
  const { t } = useTranslation();
  const { isPrivacyMode } = usePrivacy();
  const {
    totalMonthly,
    budgetConfig,
    getAllocatedBalance,
    getSpentThisMonth,
    getAvailableBudget,
    getMonthlyBudgetTarget,
    totalDebtMonthly,
  } = useBudget();

  const [showConfigModal, setShowConfigModal] = useState(false);

  const allocated = getAllocatedBalance();
  const spent = getSpentThisMonth();
  const available = getAvailableBudget();
  const bnplCommitment = totalDebtMonthly;
  const budgetTarget = getMonthlyBudgetTarget() || totalMonthly;

  return (
    <div className="space-y-6 animate-in fade-in duration-500 pb-20">
      {/* Header with Settings Button */}
      <FeatureHeader
        icon={<Wallet size={24} />}
        title={t("budget.title")}
        subtitle={t("budget.subtitle")}
        color="emerald"
        actions={
          <Button
            variant="ghost"
            icon={<Settings size={20} />}
            onClick={() => setShowConfigModal(true)}
            className="text-slate-500 dark:text-slate-400 hover:text-blue-500"
          />
        }
      />

      {/* Config Modal */}
      <BudgetConfigModal
        isOpen={showConfigModal}
        onClose={() => setShowConfigModal(false)}
      />

      {/* 4-Metric Budget Overview */}
      <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
        {/* Budget Target */}
        <div className="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-slate-200 dark:border-slate-800 shadow-sm">
          <div className="flex items-center gap-2 mb-2">
            <div className="p-1.5 bg-slate-100 dark:bg-slate-800 rounded-lg">
              <Wallet size={16} className="text-slate-500" />
            </div>
            <span className="text-[10px] uppercase font-bold text-slate-500">
              {t("budget.target_label", "Budget Target")}
            </span>
          </div>
          <p className="text-xl font-mono font-bold text-slate-800 dark:text-white">
            {formatCurrency(budgetTarget, i18n.language, "EUR", isPrivacyMode)}
          </p>
          <p className="text-[10px] text-slate-400 mt-1">
            {t("budget.planned_monthly", "Spese pianificate")}
          </p>
        </div>

        {/* Allocated (from Asset) */}
        <div className="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-emerald-200 dark:border-emerald-800 shadow-sm">
          <div className="flex items-center gap-2 mb-2">
            <div className="p-1.5 bg-emerald-100 dark:bg-emerald-900/30 rounded-lg">
              <PiggyBank
                size={16}
                className="text-emerald-600 dark:text-emerald-400"
              />
            </div>
            <span className="text-[10px] uppercase font-bold text-emerald-600 dark:text-emerald-400">
              {t("budget.allocated_label", "Accantonato")}
            </span>
          </div>
          <p className="text-xl font-mono font-bold text-emerald-600 dark:text-emerald-400">
            {formatCurrency(allocated, i18n.language, "EUR", isPrivacyMode)}
          </p>
          <p className="text-[10px] text-slate-400 mt-1">
            {budgetConfig.budgetAssetId
              ? t("budget.from_asset", "Dal conto accantonamento")
              : t("budget.no_asset_linked", "Nessun conto collegato")}
          </p>
        </div>

        {/* Spent */}
        <div className="bg-white dark:bg-slate-900 rounded-2xl p-4 border border-amber-200 dark:border-amber-800 shadow-sm">
          <div className="flex items-center gap-2 mb-2">
            <div className="p-1.5 bg-amber-100 dark:bg-amber-900/30 rounded-lg">
              <Receipt
                size={16}
                className="text-amber-600 dark:text-amber-400"
              />
            </div>
            <span className="text-[10px] uppercase font-bold text-amber-600 dark:text-amber-400">
              {t("budget.spent_label", "Speso")}
            </span>
          </div>
          <p className="text-xl font-mono font-bold text-amber-600 dark:text-amber-400">
            {formatCurrency(spent, i18n.language, "EUR", isPrivacyMode)}
          </p>
          {bnplCommitment > 0 && (
            <p className="text-[10px] text-slate-400 mt-1">
              +{" "}
              {formatCurrency(
                bnplCommitment,
                i18n.language,
                "EUR",
                isPrivacyMode
              )}{" "}
              {t("budget.bnpl_commitment", "rate BNPL")}
            </p>
          )}
        </div>

        {/* Available */}
        <div
          className={`bg-white dark:bg-slate-900 rounded-2xl p-4 border shadow-sm ${
            available >= 0
              ? "border-blue-200 dark:border-blue-800"
              : "border-red-200 dark:border-red-800"
          }`}
        >
          <div className="flex items-center gap-2 mb-2">
            <div
              className={`p-1.5 rounded-lg ${
                available >= 0
                  ? "bg-blue-100 dark:bg-blue-900/30"
                  : "bg-red-100 dark:bg-red-900/30"
              }`}
            >
              <Coins
                size={16}
                className={
                  available >= 0
                    ? "text-blue-600 dark:text-blue-400"
                    : "text-red-600 dark:text-red-400"
                }
              />
            </div>
            <span
              className={`text-[10px] uppercase font-bold ${
                available >= 0
                  ? "text-blue-600 dark:text-blue-400"
                  : "text-red-600 dark:text-red-400"
              }`}
            >
              {t("budget.available_label", "Disponibile")}
            </span>
          </div>
          <p
            className={`text-xl font-mono font-bold ${
              available >= 0
                ? "text-blue-600 dark:text-blue-400"
                : "text-red-600 dark:text-red-400"
            }`}
          >
            {formatCurrency(available, i18n.language, "EUR", isPrivacyMode)}
          </p>
          <p className="text-[10px] text-slate-400 mt-1">
            {t("budget.calculated_formula", "Accantonato - Speso - Rate")}
          </p>
        </div>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <VariableCostsCard />
        <FixedCostsCard />
      </div>
    </div>
  );
};

export default BudgetDashboard;
