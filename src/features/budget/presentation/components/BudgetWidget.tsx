import React, { useEffect } from "react";
import { useTranslation } from "react-i18next";
import { Wallet } from "lucide-react";
import { useBudget } from "../../application/useBudget";
import { formatCurrency } from "../../../../shared/utils";
import WidgetCard from "../../../../components/modules/dashboard/WidgetCard";
import { useFeatureValidation } from "../../../../core/validation/useFeatureValidation";

const BudgetWidget = () => {
  const { totalMonthly, totalVariableMonthly, totalSubsMonthly } = useBudget();
  const { t, i18n } = useTranslation();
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
      metric={formatCurrency(totalMonthly, i18n.language)}
      metricLabel={t("dashboard.total_monthly_cost", "Costo Mensile Totale")}
    >
      <div className="flex-1 space-y-4 pt-2">
        {/* Breakdown */}
        <div className="grid grid-cols-2 gap-4 text-center h-full">
          <div className="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 flex flex-col justify-center">
            <span className="text-[10px] text-slate-400 uppercase font-bold block mb-1">
              {t("dashboard.fixed", "Fissi")}
            </span>
            <span className="font-bold text-slate-700 dark:text-slate-300">
              {formatCurrency(totalSubsMonthly, i18n.language)}
            </span>
          </div>
          <div className="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 flex flex-col justify-center">
            <span className="text-[10px] text-slate-400 uppercase font-bold block mb-1">
              {t("dashboard.variable", "Variabili")}
            </span>
            <span className="font-bold text-slate-700 dark:text-slate-300">
              {formatCurrency(totalVariableMonthly, i18n.language)}
            </span>
          </div>
        </div>
      </div>
    </WidgetCard>
  );
};

export default BudgetWidget;
