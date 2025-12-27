/**
 * Analytics Page
 *
 * Comprehensive financial analytics dashboard with realistic data.
 */

import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import {
  BarChart3,
  TrendingUp,
  PieChart,
  Wallet,
  Target,
  CreditCard,
} from "lucide-react";
import { useAnalytics } from "../../application/useAnalytics";
import { useProjections } from "../../application/useProjections";
import { usePrivacy } from "@context/PrivacyContext";
import NetWorthChart from "../components/NetWorthChart";
import SpendingPieChart from "../components/SpendingPieChart";
import ProjectionsChart from "../components/ProjectionsChart";
import ExportAnalytics from "../components/ExportAnalytics";
import { formatCurrency } from "../../../../shared/utils";
import { FeatureHeader } from "../../../../core/ui";

type TimeRange = 3 | 6 | 12 | "all";

const AnalyticsPage: React.FC = () => {
  const { t, i18n } = useTranslation();
  const { isPrivacyMode } = usePrivacy();
  const { currentNetWorth, getSavingsRate, getSummary, getRealSavingsRate } =
    useAnalytics();
  const { getFinancialFreedomProjection, getGoalProjections } =
    useProjections();

  const [timeRange, setTimeRange] = useState<TimeRange>(6);
  const summary = getSummary();
  const realSavingsRate = getRealSavingsRate(3);
  const freedomProjection = getFinancialFreedomProjection();
  const goalProjections = getGoalProjections();

  // Count goals near completion (< 6 months)
  const nearCompletionGoals = goalProjections.filter(
    (g) =>
      g.monthsToCompletion !== null &&
      g.monthsToCompletion <= 6 &&
      g.monthsToCompletion > 0
  ).length;

  return (
    <div className="space-y-8 animate-fade-in pb-24">
      {/* Header */}
      <FeatureHeader
        icon={<BarChart3 size={24} />}
        title={t("analytics.title", "Analisi & Report")}
        subtitle={t(
          "analytics.subtitle",
          "Dati reali basati sulle tue transazioni"
        )}
        color="purple"
        actions={<ExportAnalytics />}
      />

      {/* Time Range Selector */}
      <div className="flex items-center justify-end gap-2">
        <span className="text-xs text-slate-500 mr-2">
          {t("analytics.time_range", "Periodo")}:
        </span>
        {(["3", "6", "12", "all"] as const).map((range) => (
          <button
            key={range}
            onClick={() =>
              setTimeRange(
                range === "all" ? "all" : (parseInt(range) as 3 | 6 | 12)
              )
            }
            className={`px-3 py-1 text-xs font-medium rounded-lg transition-colors ${
              timeRange === (range === "all" ? "all" : parseInt(range))
                ? "bg-purple-600 text-white"
                : "bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-slate-700"
            }`}
          >
            {range === "all" ? "Tutto" : `${range}m`}
          </button>
        ))}
      </div>

      {/* Summary Cards */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <SummaryCard
          icon={<Wallet />}
          title={t("analytics.net_worth", "Patrimonio Netto")}
          value={formatCurrency(
            currentNetWorth,
            i18n.language,
            "EUR",
            isPrivacyMode
          )}
          change={`${summary.netWorthChangePercent >= 0 ? "+" : ""}${
            summary.netWorthChangePercent
          }%`}
          isPositive={summary.netWorthChangePercent >= 0}
          color="emerald"
        />
        <SummaryCard
          icon={<TrendingUp />}
          title={t("analytics.real_savings_rate", "Tasso Risparmio Reale")}
          value={`${realSavingsRate}%`}
          change={t("analytics.last_3_months", "Ultimi 3 mesi")}
          isPositive={realSavingsRate > 0}
          color="blue"
        />
        <SummaryCard
          icon={<PieChart />}
          title={t("analytics.top_expense", "Spesa Top")}
          value={summary.topSpendingCategory}
          change={t("analytics.category", "Categoria")}
          color="amber"
        />
        <SummaryCard
          icon={<BarChart3 />}
          title={t("analytics.monthly_savings", "Risparmio Mensile")}
          value={formatCurrency(
            summary.avgMonthlySavings,
            i18n.language,
            "EUR",
            isPrivacyMode
          )}
          change={t("analytics.average", "Media")}
          isPositive={summary.avgMonthlySavings >= 0}
          color="purple"
        />
      </div>

      {/* Charts Row 1 */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {/* Net Worth History */}
        <div className="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-100 dark:border-slate-800 shadow-sm">
          <h3 className="text-lg font-bold text-slate-800 dark:text-white mb-4">
            {t("analytics.net_worth_history", "Storico Patrimonio")}
          </h3>
          <NetWorthChart months={timeRange === "all" ? 12 : timeRange} />
        </div>

        {/* Spending Breakdown (Actual Transactions) */}
        <div className="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-100 dark:border-slate-800 shadow-sm">
          <h3 className="text-lg font-bold text-slate-800 dark:text-white mb-4">
            {t("analytics.actual_spending", "Spese Reali")}
          </h3>
          <SpendingPieChart />
        </div>
      </div>

      {/* Projections Section */}
      <div className="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-100 dark:border-slate-800 shadow-sm">
        <div className="flex items-center justify-between mb-4">
          <h3 className="text-lg font-bold text-slate-800 dark:text-white">
            {t("analytics.projections", "Proiezioni Future")}
          </h3>
          <span className="text-xs text-slate-400">
            {t("analytics.based_on_trend", "Basato sul trend storico")}
          </span>
        </div>
        <ProjectionsChart projectionMonths={12} />
      </div>

      {/* Goals & Debt Summary */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        {/* Goals Progress */}
        <div className="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-100 dark:border-slate-800 shadow-sm">
          <div className="flex items-center gap-3 mb-4">
            <div className="p-2 bg-pink-100 dark:bg-pink-900/30 rounded-xl text-pink-600 dark:text-pink-400">
              <Target size={20} />
            </div>
            <h3 className="text-lg font-bold text-slate-800 dark:text-white">
              {t("analytics.goals_overview", "Obiettivi")}
            </h3>
          </div>
          <div className="space-y-3">
            <div className="flex justify-between text-sm">
              <span className="text-slate-500">
                {t("analytics.total_goals", "Obiettivi totali")}
              </span>
              <span className="font-bold text-slate-800 dark:text-white">
                {goalProjections.length}
              </span>
            </div>
            <div className="flex justify-between text-sm">
              <span className="text-slate-500">
                {t("analytics.near_completion", "In completamento (< 6m)")}
              </span>
              <span className="font-bold text-emerald-500">
                {nearCompletionGoals}
              </span>
            </div>
            {freedomProjection.allGoalsCompletedIn && (
              <div className="flex justify-between text-sm pt-2 border-t border-slate-100 dark:border-slate-800">
                <span className="text-slate-500">
                  {t("analytics.all_completed_in", "Tutti completati tra")}
                </span>
                <span className="font-bold text-purple-500">
                  {freedomProjection.allGoalsCompletedIn}{" "}
                  {t("common.months", "mesi")}
                </span>
              </div>
            )}
          </div>
        </div>

        {/* Debt Status */}
        <div className="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-100 dark:border-slate-800 shadow-sm">
          <div className="flex items-center gap-3 mb-4">
            <div className="p-2 bg-amber-100 dark:bg-amber-900/30 rounded-xl text-amber-600 dark:text-amber-400">
              <CreditCard size={20} />
            </div>
            <h3 className="text-lg font-bold text-slate-800 dark:text-white">
              {t("analytics.debt_status", "Stato Debiti")}
            </h3>
          </div>
          <div className="space-y-3">
            {freedomProjection.monthsToDebtFree ? (
              <>
                <div className="flex justify-between text-sm">
                  <span className="text-slate-500">
                    {t("analytics.debt_free_in", "Libero dai debiti tra")}
                  </span>
                  <span className="font-bold text-emerald-500">
                    {freedomProjection.monthsToDebtFree}{" "}
                    {t("common.months", "mesi")}
                  </span>
                </div>
              </>
            ) : (
              <div className="text-sm text-slate-500 text-center py-4">
                {t("analytics.no_debts", "Nessun debito attivo 🎉")}
              </div>
            )}
          </div>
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
  color = "blue",
}: {
  icon: React.ReactNode;
  title: string;
  value: string;
  change: string;
  isPositive?: boolean;
  color?: "blue" | "emerald" | "amber" | "purple";
}) => {
  const colorClasses = {
    blue: "bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400",
    emerald:
      "bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400",
    amber:
      "bg-amber-100 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400",
    purple:
      "bg-purple-100 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400",
  };

  return (
    <div className="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-100 dark:border-slate-800 shadow-sm">
      <div className="flex items-center gap-3 mb-3">
        <div className={`p-2 rounded-xl ${colorClasses[color]}`}>{icon}</div>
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
};

export default AnalyticsPage;
