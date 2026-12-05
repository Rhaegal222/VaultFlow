"use client";

import React from "react";
import {
  LineChart,
  Line,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  ResponsiveContainer,
  Area,
  AreaChart,
} from "recharts";
import { useAnalytics } from "../../application/useAnalytics";
import { useTranslation } from "react-i18next";
import { formatCurrency } from "../../../../shared/utils";

interface NetWorthChartProps {
  months?: number;
}

const NetWorthChart: React.FC<NetWorthChartProps> = ({ months = 6 }) => {
  const { getNetWorthHistory } = useAnalytics();
  const { t, i18n } = useTranslation();
  const data = getNetWorthHistory(months as 3 | 6 | 12 | "all");

  // Format for display
  const chartData = data.map((d) => ({
    ...d,
    month: d.date.split("-")[1], // Just show month number
    formattedNetWorth: formatCurrency(d.netWorth, i18n.language),
  }));

  return (
    <div className="h-64 w-full">
      <ResponsiveContainer width="100%" height="100%">
        <AreaChart data={chartData}>
          <defs>
            <linearGradient id="netWorthGradient" x1="0" y1="0" x2="0" y2="1">
              <stop offset="5%" stopColor="#10b981" stopOpacity={0.3} />
              <stop offset="95%" stopColor="#10b981" stopOpacity={0} />
            </linearGradient>
          </defs>
          <CartesianGrid
            strokeDasharray="3 3"
            className="stroke-slate-200 dark:stroke-slate-700"
          />
          <XAxis
            dataKey="month"
            tick={{ fontSize: 12 }}
            className="text-slate-500"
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
            formatter={(value) => [
              formatCurrency(Number(value), i18n.language),
              t("analytics.net_worth", "Patrimonio Netto"),
            ]}
          />
          <Area
            type="monotone"
            dataKey="netWorth"
            stroke="#10b981"
            strokeWidth={2}
            fill="url(#netWorthGradient)"
          />
        </AreaChart>
      </ResponsiveContainer>
    </div>
  );
};

export default NetWorthChart;
