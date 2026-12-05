"use client";

/**
 * Projections Chart Component
 *
 * Displays historical net worth with future projections and confidence intervals.
 */

import React, { useMemo, useState } from "react";
import {
  AreaChart,
  Area,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  ResponsiveContainer,
  ReferenceLine,
} from "recharts";
import { useProjections } from "../../application/useProjections";
import { useTranslation } from "react-i18next";
import { formatCurrency } from "@/shared/utils";
import { TrendingUp, Calendar } from "lucide-react";
import { Toggle } from "@/core/ui";

interface ProjectionsChartProps {
  projectionMonths?: number;
}

const ProjectionsChart: React.FC<ProjectionsChartProps> = ({
  projectionMonths = 12,
}) => {
  const { getNetWorthProjection, getAverageMonthlySavings } = useProjections();
  const { t, i18n } = useTranslation();
  const [showConfidence, setShowConfidence] = useState(true);

  const data = useMemo(
    () => getNetWorthProjection(projectionMonths),
    [projectionMonths, getNetWorthProjection]
  );

  const avgSavings = getAverageMonthlySavings();

  // Find the boundary between historical and projected data
  const projectionStartIndex = data.findIndex((d) => d.isProjected);
  const projectionStartDate =
    projectionStartIndex >= 0 ? data[projectionStartIndex].date : null;

  // Format date for display
  const formatDate = (dateStr: string) => {
    const [year, month] = dateStr.split("-");
    const months = [
      "Gen",
      "Feb",
      "Mar",
      "Apr",
      "Mag",
      "Giu",
      "Lug",
      "Ago",
      "Set",
      "Ott",
      "Nov",
      "Dic",
    ];
    return `${months[parseInt(month) - 1]} ${year.slice(2)}`;
  };

  if (data.length === 0) {
    return (
      <div className="h-72 flex items-center justify-center text-slate-400">
        {t("analytics.no_data", "Dati insufficienti per le proiezioni")}
      </div>
    );
  }

  return (
    <div className="space-y-4">
      {/* Header with stats */}
      <div className="flex flex-wrap items-center justify-between gap-2">
        <div className="flex items-center gap-2 text-sm">
          <TrendingUp size={16} className="text-emerald-500" />
          <span className="text-slate-500">
            {t("analytics.avg_monthly_savings", "Risparmio medio mensile")}:
          </span>
          <span
            className={`font-bold ${
              avgSavings >= 0 ? "text-emerald-500" : "text-red-500"
            }`}
          >
            {avgSavings >= 0 ? "+" : ""}
            {formatCurrency(avgSavings, i18n.language)}
          </span>
        </div>

        <div className="flex items-center gap-2">
          <Toggle
            checked={showConfidence}
            onChange={setShowConfidence}
            size="sm"
          />
          <span
            className="text-xs text-slate-400 cursor-pointer"
            onClick={() => setShowConfidence(!showConfidence)}
          >
            {t("analytics.show_confidence", "Mostra intervallo di confidenza")}
          </span>
        </div>
      </div>

      {/* Chart */}
      <div className="h-72 w-full">
        <ResponsiveContainer width="100%" height="100%">
          <AreaChart
            data={data}
            margin={{ top: 10, right: 30, left: 0, bottom: 0 }}
          >
            <defs>
              <linearGradient id="colorNetWorth" x1="0" y1="0" x2="0" y2="1">
                <stop offset="5%" stopColor="#10b981" stopOpacity={0.3} />
                <stop offset="95%" stopColor="#10b981" stopOpacity={0} />
              </linearGradient>
              <linearGradient id="colorProjected" x1="0" y1="0" x2="0" y2="1">
                <stop offset="5%" stopColor="#3b82f6" stopOpacity={0.3} />
                <stop offset="95%" stopColor="#3b82f6" stopOpacity={0} />
              </linearGradient>
              <linearGradient id="colorConfidence" x1="0" y1="0" x2="0" y2="1">
                <stop offset="5%" stopColor="#3b82f6" stopOpacity={0.1} />
                <stop offset="95%" stopColor="#3b82f6" stopOpacity={0.05} />
              </linearGradient>
            </defs>

            <CartesianGrid
              strokeDasharray="3 3"
              stroke="rgba(100, 116, 139, 0.2)"
            />
            <XAxis
              dataKey="date"
              tickFormatter={formatDate}
              stroke="#64748b"
              fontSize={10}
            />
            <YAxis
              tickFormatter={(v) => `${(v / 1000).toFixed(0)}k`}
              stroke="#64748b"
              fontSize={10}
            />

            <Tooltip
              contentStyle={{
                backgroundColor: "rgba(15, 23, 42, 0.95)",
                border: "1px solid rgba(100, 116, 139, 0.3)",
                borderRadius: "12px",
                padding: "12px",
              }}
              labelFormatter={(label) => formatDate(String(label))}
              formatter={(value, name) => {
                let label = "Patrimonio";
                if (name === "confidenceHigh") label = "Stima alta";
                if (name === "confidenceLow") label = "Stima bassa";
                return [formatCurrency(Number(value), i18n.language), label];
              }}
            />

            {/* Confidence interval */}
            {showConfidence && (
              <>
                <Area
                  type="monotone"
                  dataKey="confidenceHigh"
                  stroke="transparent"
                  fill="url(#colorConfidence)"
                />
                <Area
                  type="monotone"
                  dataKey="confidenceLow"
                  stroke="transparent"
                  fill="transparent"
                />
              </>
            )}

            {/* Main line */}
            <Area
              type="monotone"
              dataKey="netWorth"
              stroke="#10b981"
              strokeWidth={2}
              fill="url(#colorNetWorth)"
              dot={(props: any) => {
                const { cx, cy, payload } = props;
                if (payload.isProjected) {
                  return (
                    <circle
                      cx={cx}
                      cy={cy}
                      r={3}
                      fill="#3b82f6"
                      stroke="#fff"
                      strokeWidth={1}
                    />
                  );
                }
                return (
                  <circle
                    cx={cx}
                    cy={cy}
                    r={3}
                    fill="#10b981"
                    stroke="#fff"
                    strokeWidth={1}
                  />
                );
              }}
            />

            {/* Projection start line */}
            {projectionStartDate && (
              <ReferenceLine
                x={projectionStartDate}
                stroke="#3b82f6"
                strokeDasharray="5 5"
                label={{
                  value: "Proiezione",
                  position: "top",
                  fill: "#3b82f6",
                  fontSize: 10,
                }}
              />
            )}
          </AreaChart>
        </ResponsiveContainer>
      </div>

      {/* Legend */}
      <div className="flex justify-center gap-6 text-xs">
        <div className="flex items-center gap-2">
          <div className="w-3 h-3 rounded-full bg-emerald-500"></div>
          <span className="text-slate-400">
            {t("analytics.historical", "Storico")}
          </span>
        </div>
        <div className="flex items-center gap-2">
          <div className="w-3 h-3 rounded-full bg-blue-500"></div>
          <span className="text-slate-400">
            {t("analytics.projected", "Proiezione")}
          </span>
        </div>
      </div>
    </div>
  );
};

export default ProjectionsChart;
