"use client";

import React, { useEffect } from "react";
import { useTranslation } from "react-i18next";
import { Wallet } from "lucide-react";
import { useBudget } from "../../application/useBudget";
import { formatCurrency } from "../../../../shared/utils";
import { usePrivacy } from "@context/PrivacyContext";
import WidgetCard from "../../../../components/modules/dashboard/WidgetCard";
import { useFeatureValidation } from "../../../../core/validation/useFeatureValidation";

const BudgetWidget = () => {
  const { totalMonthly, totalVariableMonthly, totalSubsMonthly } = useBudget();
  const { t, i18n } = useTranslation();
  const { isPrivacyMode } = usePrivacy();
  const { setValidationResult } = useFeatureValidation("budget");

  useEffect(() => {
    // Basic validation
    setValidationResult({
      isValid: totalMonthly > 0,
      issues: [],
    });
  }, [totalMonthly, setValidationResult]);

  return (
    <WidgetCard
      title={t("budget.title", "Budget & Lifestyle")}
      subtitle={t("dashboard.monthly_overview", "Panoramica mensile")}
      icon={<Wallet size={20} />}
      iconClassName="bg-teal-100 dark:bg-teal-900/30 text-teal-600 dark:text-teal-400"
      glowColor="teal"
      detailsLink="/budget"
      metric={formatCurrency(totalMonthly, i18n.language, "EUR", isPrivacyMode)}
      metricLabel={t("dashboard.total_monthly_cost", "Costo Mensile Totale")}
    >
      <div className="flex flex-col justify-end h-full mt-1">
        {/* Compact Breakdown */}
        <div className="grid grid-cols-2 gap-2 text-center">
          <div className="py-1.5 px-2 rounded-lg bg-slate-50 dark:bg-slate-800/50">
            <span className="text-[9px] text-slate-400 uppercase font-bold block">
              {t("dashboard.fixed", "Fissi")}
            </span>
            <span className="font-bold text-sm text-slate-700 dark:text-slate-300">
              {formatCurrency(
                totalSubsMonthly,
                i18n.language,
                "EUR",
                isPrivacyMode
              )}
            </span>
          </div>
          <div className="py-1.5 px-2 rounded-lg bg-slate-50 dark:bg-slate-800/50">
            <span className="text-[9px] text-slate-400 uppercase font-bold block">
              {t("dashboard.variable", "Variabili")}
            </span>
            <span className="font-bold text-sm text-slate-700 dark:text-slate-300">
              {formatCurrency(
                totalVariableMonthly,
                i18n.language,
                "EUR",
                isPrivacyMode
              )}
            </span>
          </div>
        </div>
      </div>
    </WidgetCard>
  );
};

export default BudgetWidget;
