import React from "react";
import { useFinance } from "../context/FinanceContext";
import { useTranslation } from "react-i18next";
import { useOutletContext } from "react-router-dom";
import { ShoppingBasket, CalendarClock, Wallet } from "lucide-react";
import { ConfigurationCard } from "../components/ui/ConfigurationCard";
import { formatCurrency, normalizeToMonthly } from "../services/financeService";

const Budget = () => {
  const { configuration } = useFinance();
  const { onOpenConfig } = useOutletContext<{
    onOpenConfig: (step?: number) => void;
  }>();
  const { t, i18n } = useTranslation();
  const { profile, currency } = configuration;
  const { lifestyle } = profile;

  // CALCULATIONS
  const totalVariableMonthly = (lifestyle.budgetCategories || []).reduce(
    (acc, cat) => acc + normalizeToMonthly(cat.amount, cat.frequency),
    0
  );

  const totalSubsMonthly = (lifestyle.subscriptions || []).reduce(
    (acc, sub) => acc + normalizeToMonthly(sub.cost, sub.frequency),
    0
  );

  const totalMonthly = totalVariableMonthly + totalSubsMonthly;

  const getFrequencyLabel = (freq: string) => {
    switch (freq) {
      case "WEEKLY":
        return t("frequency.weekly");
      case "BIWEEKLY":
        return t("frequency.biweekly");
      case "MONTHLY":
        return t("frequency.monthly");
      case "QUARTERLY":
        return t("frequency.quarterly");
      case "BIANNUAL":
        return t("frequency.biannual");
      case "ANNUAL":
        return t("frequency.annual");
      case "BIENNIAL":
        return t("frequency.biennial");
      default:
        return freq;
    }
  };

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
            {formatCurrency(totalMonthly, i18n.language, currency)}
          </p>
        </div>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {/* VARIABLE COSTS */}
        <ConfigurationCard
          onClick={() => onOpenConfig(3)}
          className="cursor-pointer hover:border-blue-500/50 transition-colors"
          icon={<ShoppingBasket className="text-blue-500" size={24} />}
          title={t("budget.variable_costs")}
          subtitle={`${formatCurrency(
            totalVariableMonthly,
            i18n.language,
            currency
          )} / ${t("frequency.monthly")}`}
          topRightValue={formatCurrency(
            totalVariableMonthly,
            i18n.language,
            currency
          )}
          topRightLabel={t("budget.total_monthly")}
          topRightValueClassName="text-emerald-900 dark:text-emerald-400"
        >
          <div className="space-y-4">
            {(lifestyle.budgetCategories || []).map((cat) => (
              <div
                key={cat.id}
                className="flex items-center justify-between p-3 bg-slate-50 dark:bg-slate-900 rounded-lg border border-slate-100 dark:border-slate-800"
              >
                <div className="flex items-center gap-3">
                  <div className="w-8 h-8 rounded-full bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center text-blue-600 dark:text-blue-400 font-bold text-xs">
                    {cat.name.charAt(0)}
                  </div>
                  <div>
                    <p className="font-bold text-sm text-slate-700 dark:text-slate-200">
                      {cat.name}
                    </p>
                    <p className="text-[10px] text-slate-500 uppercase">
                      {formatCurrency(cat.amount, i18n.language, currency)} /{" "}
                      {getFrequencyLabel(cat.frequency)}
                    </p>
                  </div>
                </div>
                <div className="text-right">
                  <p className="font-mono font-bold text-slate-700 dark:text-slate-300">
                    {formatCurrency(
                      normalizeToMonthly(cat.amount, cat.frequency),
                      i18n.language,
                      currency
                    )}
                  </p>
                  <p className="text-[9px] text-slate-400">
                    / {t("frequency.monthly").toLowerCase()}
                  </p>
                </div>
              </div>
            ))}
            {(lifestyle.budgetCategories || []).length === 0 && (
              <p className="text-center py-4 text-sm text-slate-400 italic">
                {t("budget.no_categories")}
              </p>
            )}
          </div>
        </ConfigurationCard>

        {/* SUBSCRIPTIONS */}
        <ConfigurationCard
          onClick={() => onOpenConfig(3)}
          className="cursor-pointer hover:border-purple-500/50 transition-colors"
          icon={<CalendarClock className="text-purple-500" size={24} />}
          title={t("budget.fixed_costs")}
          subtitle={`${formatCurrency(
            totalSubsMonthly,
            i18n.language,
            currency
          )} / ${t("frequency.monthly")}`}
          topRightValue={formatCurrency(
            totalSubsMonthly,
            i18n.language,
            currency
          )}
          topRightLabel={t("budget.total_monthly")}
          topRightValueClassName="text-emerald-900 dark:text-emerald-400"
        >
          <div className="space-y-4">
            {(lifestyle.subscriptions || []).map((sub) => (
              <div
                key={sub.id}
                className="flex items-center justify-between p-3 bg-slate-50 dark:bg-slate-900 rounded-lg border border-slate-100 dark:border-slate-800"
              >
                <div className="flex items-center gap-3">
                  <div className="w-8 h-8 rounded-full bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center text-purple-600 dark:text-purple-400 font-bold text-xs">
                    {sub.name.charAt(0)}
                  </div>
                  <div>
                    <p className="font-bold text-sm text-slate-700 dark:text-slate-200">
                      {sub.name}
                    </p>
                    <p className="text-[10px] text-slate-500 uppercase">
                      {formatCurrency(sub.cost, i18n.language, currency)} /{" "}
                      {getFrequencyLabel(sub.frequency)}
                    </p>
                  </div>
                </div>
                <div className="text-right">
                  <p className="font-mono font-bold text-slate-700 dark:text-slate-300">
                    {formatCurrency(
                      normalizeToMonthly(sub.cost, sub.frequency),
                      i18n.language,
                      currency
                    )}
                  </p>
                  <p className="text-[9px] text-slate-400">
                    / {t("frequency.monthly").toLowerCase()}
                  </p>
                </div>
              </div>
            ))}
            {(lifestyle.subscriptions || []).length === 0 && (
              <p className="text-center py-4 text-sm text-slate-400 italic">
                {t("budget.no_subscriptions")}
              </p>
            )}
          </div>
        </ConfigurationCard>
      </div>
    </div>
  );
};

export default Budget;
