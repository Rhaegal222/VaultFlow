"use client";

import React from "react";
import { useTranslation } from "react-i18next";
import { CheckCircle2, MinusCircle } from "lucide-react";
import { GoalProjectionResult } from "../../../domain/goalProjection";
import { formatCurrency } from "../../../../../shared/utils";

interface ScenarioComparisonTableProps {
  projection: GoalProjectionResult;
}

/**
 * Month-by-month table, one column per scenario, with the crossing month
 * (first month the balance reaches the target) called out per scenario.
 */
const ScenarioComparisonTable: React.FC<ScenarioComparisonTableProps> = ({
  projection,
}) => {
  const { t, i18n } = useTranslation();

  return (
    <div className="overflow-x-auto">
      <table className="w-full text-sm border-collapse">
        <thead>
          <tr className="border-b border-slate-200 dark:border-slate-700">
            <th className="text-left py-2 pr-4 text-[11px] uppercase font-bold text-slate-500 tracking-wider">
              {t("funds.goals.month_axis")}
            </th>
            {projection.scenarios.map((scenario) => (
              <th
                key={scenario.scenarioId}
                className="text-right py-2 px-3 text-[11px] uppercase font-bold text-slate-500 tracking-wider"
              >
                {scenario.scenarioName}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {Array.from({ length: projection.horizonMonths + 1 }, (_, month) => month).map(
            (month) => (
              <tr
                key={month}
                className="border-b border-slate-100 dark:border-slate-800/60"
              >
                <td className="py-2 pr-4 font-mono text-slate-500">
                  {month === 0 ? t("funds.goals.month_zero") : month}
                </td>
                {projection.scenarios.map((scenario) => {
                  const point = scenario.months.find((m) => m.month === month);
                  const isCrossing = scenario.targetCrossingMonth === month;

                  return (
                    <td
                      key={scenario.scenarioId}
                      className={`text-right py-2 px-3 font-mono ${
                        isCrossing
                          ? "bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-400 font-bold rounded"
                          : "text-slate-700 dark:text-slate-300"
                      }`}
                    >
                      <div className="flex items-center justify-end gap-1">
                        {isCrossing && <CheckCircle2 size={13} className="shrink-0" />}
                        {point ? formatCurrency(point.balance, i18n.language) : "—"}
                      </div>
                    </td>
                  );
                })}
              </tr>
            )
          )}
        </tbody>
      </table>

      <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-4">
        {projection.scenarios.map((scenario) => (
          <div
            key={scenario.scenarioId}
            className="flex items-center gap-2 bg-slate-50 dark:bg-slate-800/30 border border-slate-200 dark:border-slate-700/50 rounded-xl px-3 py-2"
          >
            {scenario.reachesTarget ? (
              <CheckCircle2 size={16} className="text-emerald-500 shrink-0" />
            ) : (
              <MinusCircle size={16} className="text-slate-400 shrink-0" />
            )}
            <div className="text-xs">
              <span className="font-semibold text-slate-700 dark:text-slate-200">
                {scenario.scenarioName}:{" "}
              </span>
              {scenario.reachesTarget ? (
                <span className="text-slate-500 dark:text-slate-400">
                  {t("funds.goals.crosses_target_at", {
                    month: scenario.targetCrossingMonth,
                  })}
                </span>
              ) : (
                <span className="text-slate-500 dark:text-slate-400">
                  {t("funds.goals.never_crosses_target")}
                </span>
              )}
            </div>
          </div>
        ))}
      </div>
    </div>
  );
};

export default ScenarioComparisonTable;
