import React from "react";
import { useTranslation } from "react-i18next";
import { BarChart3, TrendingUp, PieChart, Wallet } from "lucide-react";
import { useAnalytics } from "../../application/useAnalytics";
import NetWorthChart from "../components/NetWorthChart";
import SpendingPieChart from "../components/SpendingPieChart";
import { formatCurrency } from "../../../../shared/utils";

const AnalyticsPage: React.FC = () => {
  const { t, i18n } = useTranslation();
  const { currentNetWorth, getSavingsRate, getSummary } = useAnalytics();
  const summary = getSummary();
  const savingsRate = getSavingsRate();

  return (
    <div className="space-y-8 animate-fade-in pb-24">
      {/* Header */}
      <div>
        <h1 className="text-3xl font-bold text-slate-900 dark:text-white">
          {t("analytics.title", "Analisi & Report")}
        </h1>
        <p className="text-slate-500 dark:text-slate-400">
          {t(
            "analytics.subtitle",
            "Panoramica delle tue performance finanziarie"
          )}
        </p>
      </div>

      {/* Summary Cards */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <SummaryCard
          icon={<Wallet />}
          title={t("analytics.net_worth", "Patrimonio Netto")}
          value={formatCurrency(currentNetWorth, i18n.language)}
          change={`${summary.netWorthChangePercent >= 0 ? "+" : ""}${
            summary.netWorthChangePercent
          }%`}
          isPositive={summary.netWorthChangePercent >= 0}
        />
        <SummaryCard
          icon={<TrendingUp />}
          title={t("analytics.savings_rate", "Tasso Risparmio")}
          value={`${savingsRate}%`}
          change={t("analytics.monthly", "Mensile")}
        />
        <SummaryCard
          icon={<PieChart />}
          title={t("analytics.top_expense", "Spesa Top")}
          value={summary.topSpendingCategory}
          change={t("analytics.category", "Categoria")}
        />
        <SummaryCard
          icon={<BarChart3 />}
          title={t("analytics.monthly_change", "Variazione")}
          value={formatCurrency(summary.netWorthChange, i18n.language)}
          change={t("analytics.vs_last_month", "vs mese scorso")}
          isPositive={summary.netWorthChange >= 0}
        />
      </div>

      {/* Charts Row */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {/* Net Worth History */}
        <div className="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-100 dark:border-slate-800 shadow-sm">
          <h3 className="text-lg font-bold text-slate-800 dark:text-white mb-4">
            {t("analytics.net_worth_history", "Storico Patrimonio")}
          </h3>
          <NetWorthChart months={6} />
        </div>

        {/* Spending Breakdown */}
        <div className="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-100 dark:border-slate-800 shadow-sm">
          <h3 className="text-lg font-bold text-slate-800 dark:text-white mb-4">
            {t("analytics.spending_breakdown", "Ripartizione Spese")}
          </h3>
          <SpendingPieChart />
        </div>
      </div>
    </div>
  );
};

// Summary Card Component
const SummaryCard = ({
  icon,
  title,
  value,
  change,
  isPositive,
}: {
  icon: React.ReactNode;
  title: string;
  value: string;
  change: string;
  isPositive?: boolean;
}) => (
  <div className="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-100 dark:border-slate-800 shadow-sm">
    <div className="flex items-center gap-3 mb-3">
      <div className="p-2 bg-blue-100 dark:bg-blue-900/30 rounded-xl text-blue-600 dark:text-blue-400">
        {icon}
      </div>
      <span className="text-xs font-bold text-slate-500 uppercase">
        {title}
      </span>
    </div>
    <div className="text-2xl font-bold text-slate-900 dark:text-white">
      {value}
    </div>
    <div
      className={`text-xs font-medium mt-1 ${
        isPositive === true
          ? "text-emerald-500"
          : isPositive === false
          ? "text-red-500"
          : "text-slate-400"
      }`}
    >
      {change}
    </div>
  </div>
);

export default AnalyticsPage;
