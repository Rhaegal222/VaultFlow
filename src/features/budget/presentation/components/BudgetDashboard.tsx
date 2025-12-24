import React from "react";
import { useTranslation } from "react-i18next";
import { Wallet } from "lucide-react";
import { formatCurrency } from "../../../../shared/utils";
import i18n from "../../../../core/i18n";
import { useBudget } from "../../application/useBudget";
import VariableCostsCard from "./VariableCostsCard";
import FixedCostsCard from "./FixedCostsCard";

// Load feature translations
import { it } from "../../locales/it";
import { en } from "../../locales/en";
if (!i18n.hasResourceBundle("it", "budget"))
  i18n.addResourceBundle("it", "translation", { budget: it }, true, true);
if (!i18n.hasResourceBundle("en", "budget"))
  i18n.addResourceBundle("en", "translation", { budget: en }, true, true);

const BudgetDashboard = () => {
  const { t } = useTranslation();
  const { totalMonthly } = useBudget();

  return (
    <div className="space-y-6 animate-in fade-in duration-500 pb-20">
      {/* Header */}
      <div className="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div className="flex items-center gap-3">
          <div className="p-3 bg-blue-500/10 rounded-xl">
            <Wallet className="text-blue-500" size={24} />
          </div>
          <div>
            <h2 className="text-xl font-bold text-slate-800 dark:text-white">
              {t("budget.title")}
            </h2>
            <p className="text-slate-500 dark:text-slate-400 text-sm">
              {t("budget.subtitle")}
            </p>
          </div>
        </div>
        <div className="bg-emerald-500/10 dark:bg-emerald-900/20 px-4 py-2 rounded-xl border border-emerald-500/20">
          <p className="text-[10px] uppercase font-bold text-emerald-600 dark:text-emerald-400 mb-0.5">
            {t("budget.total_monthly")}
          </p>
          <p className="text-2xl font-mono font-bold text-emerald-600 dark:text-emerald-400">
            {formatCurrency(totalMonthly, i18n.language)}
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
