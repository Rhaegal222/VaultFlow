import React from "react";
import { useTranslation } from "react-i18next";
import { Wallet, ArrowRight, CreditCard } from "lucide-react";
import { useBudget } from "../../application/useBudget";
import { formatCurrency } from "../../../../shared/utils";
import Card from "../../../../components/ui/Card";
import { Link } from "react-router-dom";

const BudgetWidget = () => {
  const { totalMonthly, totalVariableMonthly, totalSubsMonthly } = useBudget();
  const { t, i18n } = useTranslation();

  return (
    <Card className="h-full flex flex-col">
      <div className="flex justify-between items-center mb-6">
        <div className="flex items-center gap-3">
          <div className="p-2 bg-teal-100 dark:bg-teal-900/30 rounded-lg text-teal-600 dark:text-teal-400">
            <Wallet size={20} />
          </div>
          <div>
            <h3 className="font-bold text-slate-800 dark:text-white">
              {t("budget.title", "Budget & Lifestyle")}
            </h3>
            <p className="text-xs text-slate-500">
              {t("dashboard.monthly_overview", "Panoramica mensile")}
            </p>
          </div>
        </div>
        <Link
          to="/budget"
          className="text-xs font-bold text-emerald-500 hover:text-emerald-400 flex items-center gap-1"
        >
          {t("common.details", "Dettagli")} <ArrowRight size={14} />
        </Link>
      </div>

      <div className="flex-1 space-y-4">
        {/* Total Bubble */}
        <div className="text-center p-4 bg-emerald-50 dark:bg-emerald-900/10 rounded-2xl border border-emerald-100 dark:border-emerald-900/30">
          <span className="text-[10px] uppercase font-bold text-emerald-600 dark:text-emerald-400">
            {t("dashboard.total_monthly_cost", "Costo Mensile Totale")}
          </span>
          <p className="text-2xl font-bold text-emerald-700 dark:text-emerald-300">
            {formatCurrency(totalMonthly, i18n.language)}
          </p>
        </div>

        {/* Breakdown */}
        <div className="grid grid-cols-2 gap-4 text-center">
          <div className="p-2 rounded-xl bg-slate-50 dark:bg-slate-800/50">
            <span className="text-[10px] text-slate-400 uppercase font-bold block mb-1">
              {t("dashboard.fixed", "Fissi")}
            </span>
            <span className="font-bold text-slate-700 dark:text-slate-300">
              {formatCurrency(totalSubsMonthly, i18n.language)}
            </span>
          </div>
          <div className="p-2 rounded-xl bg-slate-50 dark:bg-slate-800/50">
            <span className="text-[10px] text-slate-400 uppercase font-bold block mb-1">
              {t("dashboard.variable", "Variabili")}
            </span>
            <span className="font-bold text-slate-700 dark:text-slate-300">
              {formatCurrency(totalVariableMonthly, i18n.language)}
            </span>
          </div>
        </div>
      </div>
    </Card>
  );
};

export default BudgetWidget;
