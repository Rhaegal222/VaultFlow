"use client";

import React from "react";
import { useNavigate } from "@/core/routing";
import { useTranslation } from "react-i18next";
import { Target, ChevronRight, Layers } from "lucide-react";
import { FinancialGoal } from "../../../domain/types";
import { formatCurrency } from "../../../../../shared/utils";

interface GoalCardProps {
  goal: FinancialGoal;
}

const GoalCard: React.FC<GoalCardProps> = ({ goal }) => {
  const navigate = useNavigate();
  const { t, i18n } = useTranslation();

  return (
    <div
      className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 flex flex-col gap-4 hover:border-blue-500/50 hover:shadow-lg dark:hover:border-slate-700 transition-all cursor-pointer group"
      onClick={() => navigate(`/app/funds/goals/${goal.id}`)}
    >
      <div className="flex items-start justify-between">
        <div className="flex items-center gap-3">
          <div className="p-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-blue-500 group-hover:bg-blue-500/10 transition-colors">
            <Target size={20} />
          </div>
          <div>
            <h4 className="font-bold text-slate-800 dark:text-white text-sm">
              {goal.name}
            </h4>
            <p className="text-[11px] text-slate-500 flex items-center gap-1">
              <Layers size={12} />
              {goal.scenarios.length} {t("funds.goals.scenarios_label")}
            </p>
          </div>
        </div>
        <ChevronRight
          size={18}
          className="text-slate-300 dark:text-slate-700 group-hover:text-blue-500 transition-colors"
        />
      </div>

      <div className="flex justify-between items-end">
        <div>
          <p className="text-[10px] uppercase font-bold text-slate-500 tracking-wider mb-1">
            {t("funds.goals.starting_balance")}
          </p>
          <p className="text-xl font-mono font-bold text-slate-900 dark:text-white">
            {formatCurrency(goal.startingBalance, i18n.language)}
          </p>
        </div>
        <div className="text-right">
          <p className="text-[10px] uppercase font-bold text-slate-500 tracking-wider mb-1">
            {t("funds.target")}
          </p>
          <p className="text-lg font-mono text-slate-400">
            {formatCurrency(goal.targetAmount, i18n.language)}
          </p>
        </div>
      </div>

      {goal.targetDate && (
        <p className="text-[11px] text-slate-400">
          {t("funds.goals.target_date")}:{" "}
          {new Date(goal.targetDate).toLocaleDateString(i18n.language)}
        </p>
      )}
    </div>
  );
};

export default GoalCard;
