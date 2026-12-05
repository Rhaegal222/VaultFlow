"use client";

import React, { useMemo } from "react";
import { useTranslation } from "react-i18next";
import {
  LineChart,
  Line,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  Legend,
  ReferenceLine,
  ResponsiveContainer,
} from "recharts";
import { GoalProjectionResult } from "../../../domain/goalProjection";
import { formatCurrency } from "../../../../../shared/utils";

interface ScenarioComparisonChartProps {
  projection: GoalProjectionResult;
}

// Same palette family used elsewhere in analytics (useAnalytics.CATEGORY_COLORS)
const SCENARIO_COLORS = [
  "#3b82f6", // blue
  "#f59e0b", // amber
  "#8b5cf6", // violet
  "#10b981", // emerald
];

/**
 * Month vs. projected balance per scenario, with the goal's target as a
 * reference line. Reuses Recharts (already used by analytics/NetWorthChart)
 * rather than adding a new charting dependency.
 */
const ScenarioComparisonChart: React.FC<ScenarioComparisonChartProps> = ({
  projection,
}) => {
  const { t, i18n } = useTranslation();

  const chartData = useMemo(() => {
    const horizon = projection.horizonMonths;
    const rows: Record<string, number>[] = [];

    for (let month = 0; month <= horizon; month++) {
      const row: Record<string, number> = { month };
      projection.scenarios.forEach((scenario) => {
        const point = scenario.months.find((m) => m.month === month);
        row[scenario.scenarioName] = point ? point.balance : NaN;
      });
      rows.push(row);
    }

    return rows;
  }, [projection]);

  return (
    <div className="h-80 w-full">
      <ResponsiveContainer width="100%" height="100%">
        <LineChart data={chartData} margin={{ top: 10, right: 20, left: 0, bottom: 0 }}>
          <CartesianGrid
            strokeDasharray="3 3"
            className="stroke-slate-200 dark:stroke-slate-700"
          />
          <XAxis
            dataKey="month"
            tick={{ fontSize: 12 }}
            className="text-slate-500"
            label={{
              value: t("funds.goals.month_axis"),
              position: "insideBottom",
              offset: -3,
              fontSize: 11,
            }}
          />
          <YAxis
            tick={{ fontSize: 12 }}
            className="text-slate-500"
            tickFormatter={(value) => `€${(value / 1000).toFixed(0)}k`}
          />
          <Tooltip
            contentStyle={{
              backgroundColor: "rgba(15, 23, 42, 0.9)",
              border: "1px solid rgba(100, 116, 139, 0.3)",
              borderRadius: "12px",
              padding: "12px",
            }}
            labelStyle={{ color: "#94a3b8", fontWeight: "bold" }}
            labelFormatter={(month) => `${t("funds.goals.month_axis")} ${month}`}
            formatter={(value) => formatCurrency(Number(value), i18n.language)}
          />
          <Legend wrapperStyle={{ fontSize: 12 }} />
          <ReferenceLine
            y={projection.targetAmount}
            stroke="#ef4444"
            strokeDasharray="6 4"
            label={{
              value: t("funds.target"),
              position: "right",
              fill: "#ef4444",
              fontSize: 11,
            }}
          />
          {projection.scenarios.map((scenario, index) => (
            <Line
              key={scenario.scenarioId}
              type="monotone"
              dataKey={scenario.scenarioName}
              stroke={SCENARIO_COLORS[index % SCENARIO_COLORS.length]}
              strokeWidth={2}
              dot={false}
              connectNulls
            />
          ))}
        </LineChart>
      </ResponsiveContainer>
    </div>
  );
};

export default ScenarioComparisonChart;
