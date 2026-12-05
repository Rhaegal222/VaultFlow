"use client";

import React, { useEffect } from "react";
import { useTranslation } from "react-i18next";
import { TrendingUp, ArrowUpRight, ArrowDownRight } from "lucide-react";
import { useAnalytics } from "../../application/useAnalytics";
import WidgetCard from "../../../../components/modules/dashboard/WidgetCard";
import { useFeatureValidation } from "../../../../core/validation/useFeatureValidation";

const SavingsRateWidget: React.FC = () => {
  const { getSavingsRate, getSummary } = useAnalytics();
  const { t } = useTranslation();
  const { setValidationResult } = useFeatureValidation("analytics");

  const savingsRate = getSavingsRate();
  const summary = getSummary();

  useEffect(() => {
    setValidationResult({ isValid: true, issues: [] });
  }, [setValidationResult]);

  const isPositive = summary.netWorthChange >= 0;

  return (
    <WidgetCard
      title={t("analytics.savings_rate", "Tasso di Risparmio")}
      subtitle={`${savingsRate}% ${t("analytics.of_income", "del reddito")}`}
      icon={<TrendingUp size={20} />}
      iconClassName="bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400"
      glowColor="blue"
      detailsLink="/analytics"
      metric={`${savingsRate}%`}
      metricLabel={t("analytics.monthly_rate", "TASSO MENSILE")}
    >
      <div className="flex-1 flex flex-col justify-center space-y-3 pt-2">
        {/* Net Worth Change */}
        <div className="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 flex justify-between items-center">
          <span className="text-xs font-bold text-slate-500 uppercase">
            {t("analytics.monthly_change", "Variazione Mensile")}
          </span>
          <span
            className={`font-bold flex items-center gap-1 ${
              isPositive ? "text-emerald-500" : "text-red-500"
            }`}
          >
            {isPositive ? (
              <ArrowUpRight size={14} />
            ) : (
              <ArrowDownRight size={14} />
            )}
            {summary.netWorthChangePercent}%
          </span>
        </div>
      </div>
    </WidgetCard>
  );
};

export default SavingsRateWidget;
