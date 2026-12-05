"use client";

import React from "react";
import { Card } from "../../../core/ui";
import { LucideIcon } from "lucide-react";
import { formatCurrency } from "../../../services/financeService";
import { useTranslation } from "react-i18next";

interface StatCardProps {
  title: string;
  value: number;
  icon: LucideIcon;
  colorClass: string; // e.g. "text-emerald-500 bg-emerald-100"
}

const StatCard: React.FC<StatCardProps> = ({
  title,
  value,
  icon: Icon,
  colorClass,
}) => {
  const { i18n } = useTranslation();
  return (
    <Card className="flex items-center gap-4 hover:shadow-md transition-shadow">
      <div
        className={`p-3 rounded-xl ${colorClass} bg-opacity-20 dark:bg-opacity-20`}
      >
        <Icon size={20} />
      </div>
      <div>
        <p className="text-[10px] uppercase font-bold text-slate-500 dark:text-slate-400 tracking-wider mb-0.5">
          {title}
        </p>
        <h2 className="text-xl font-bold text-slate-900 dark:text-white leading-none">
          {formatCurrency(value, i18n.language)}
        </h2>
      </div>
    </Card>
  );
};

export default StatCard;
