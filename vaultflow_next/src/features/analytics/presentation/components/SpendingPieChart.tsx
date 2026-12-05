"use client";

import React from "react";
import {
  PieChart,
  Pie,
  Cell,
  ResponsiveContainer,
  Legend,
  Tooltip,
} from "recharts";
import { useAnalytics } from "../../application/useAnalytics";
import { useTranslation } from "react-i18next";
import { formatCurrency } from "../../../../shared/utils";

const SpendingPieChart: React.FC = () => {
  const { getSpendingBreakdown } = useAnalytics();
  const { t, i18n } = useTranslation();
  const data = getSpendingBreakdown();

  if (data.length === 0) {
    return (
      <div className="h-64 flex items-center justify-center text-slate-400">
        {t("analytics.no_spending_data", "Nessun dato di spesa disponibile")}
      </div>
    );
  }

  return (
    <div className="h-64 w-full">
      <ResponsiveContainer width="100%" height="100%">
        <PieChart>
          <Pie
            data={data as any[]}
            dataKey="amount"
            nameKey="name"
            cx="50%"
            cy="50%"
            outerRadius={80}
            innerRadius={50}
            paddingAngle={2}
          >
            {data.map((entry, index) => (
              <Cell key={`cell-${index}`} fill={entry.color} />
            ))}
          </Pie>
          <Tooltip
            contentStyle={{
              backgroundColor: "rgba(15, 23, 42, 0.9)",
              border: "1px solid rgba(100, 116, 139, 0.3)",
              borderRadius: "12px",
              padding: "12px",
            }}
            formatter={(value) => [
              formatCurrency(Number(value), i18n.language),
              t("analytics.amount", "Importo"),
            ]}
          />
        </PieChart>
      </ResponsiveContainer>
    </div>
  );
};

export default SpendingPieChart;
