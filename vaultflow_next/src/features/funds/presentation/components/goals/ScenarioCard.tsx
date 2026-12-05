"use client";

import React from "react";
import { useTranslation } from "react-i18next";
import { Trash2, Plus } from "lucide-react";
import { GoalScenario, OneTimeCost } from "../../../domain/types";
import { Input, InputCurrency, Button } from "@/core/ui";

interface ScenarioCardProps {
  scenario: GoalScenario;
  onChange: (scenario: GoalScenario) => void;
  onDelete: () => void;
}

/**
 * Inline, auto-saving editor for a single scenario (name, monthly
 * income/expenses, one-time costs, notes) — one "what if" branch of a goal.
 */
const ScenarioCard: React.FC<ScenarioCardProps> = ({
  scenario,
  onChange,
  onDelete,
}) => {
  const { t } = useTranslation();

  const netMonthly = scenario.monthlyIncome - scenario.monthlyFixedExpenses;

  const updateCost = (costId: string, patch: Partial<OneTimeCost>) => {
    onChange({
      ...scenario,
      oneTimeCosts: scenario.oneTimeCosts.map((c) =>
        c.id === costId ? { ...c, ...patch } : c
      ),
    });
  };

  const addCost = () => {
    onChange({
      ...scenario,
      oneTimeCosts: [
        ...scenario.oneTimeCosts,
        { id: crypto.randomUUID(), monthOffset: 0, amount: 0, label: "" },
      ],
    });
  };

  const removeCost = (costId: string) => {
    onChange({
      ...scenario,
      oneTimeCosts: scenario.oneTimeCosts.filter((c) => c.id !== costId),
    });
  };

  return (
    <div className="bg-slate-50 dark:bg-slate-800/30 p-4 rounded-xl border border-slate-200 dark:border-slate-700/50 space-y-4">
      <div className="flex items-start justify-between gap-3">
        <Input
          value={scenario.name}
          onChange={(e) => onChange({ ...scenario, name: e.target.value })}
          placeholder={t("funds.goals.scenario_name_placeholder")}
          className="font-bold"
        />
        <Button
          variant="ghost"
          size="sm"
          icon={<Trash2 size={14} />}
          onClick={onDelete}
          className="text-slate-500 hover:text-rose-500 shrink-0"
        />
      </div>

      <div className="grid grid-cols-2 gap-3">
        <InputCurrency
          label={t("funds.goals.monthly_income_label")}
          value={scenario.monthlyIncome}
          onChange={(val) => onChange({ ...scenario, monthlyIncome: val })}
        />
        <InputCurrency
          label={t("funds.goals.monthly_expenses_label")}
          value={scenario.monthlyFixedExpenses}
          onChange={(val) =>
            onChange({ ...scenario, monthlyFixedExpenses: val })
          }
        />
      </div>

      <p
        className={`text-xs text-right font-mono ${
          netMonthly >= 0 ? "text-emerald-600" : "text-rose-500"
        }`}
      >
        {t("funds.goals.net_monthly")}: {netMonthly >= 0 ? "+" : ""}
        {netMonthly.toFixed(2)} €/{t("funds.monthly")}
      </p>

      <div>
        <div className="flex items-center justify-between mb-2">
          <label className="block text-[10px] uppercase font-bold text-slate-500 tracking-wider">
            {t("funds.goals.one_time_costs_label")}
          </label>
          <Button
            variant="ghost"
            size="sm"
            icon={<Plus size={12} />}
            onClick={addCost}
          >
            {t("funds.goals.add_one_time_cost")}
          </Button>
        </div>

        {scenario.oneTimeCosts.length === 0 && (
          <p className="text-xs text-slate-400">
            {t("funds.goals.no_one_time_costs")}
          </p>
        )}

        <div className="space-y-2">
          {scenario.oneTimeCosts.map((cost) => (
            <div key={cost.id} className="flex items-center gap-2">
              <input
                type="number"
                value={cost.monthOffset}
                onChange={(e) =>
                  updateCost(cost.id, {
                    monthOffset: parseInt(e.target.value, 10) || 0,
                  })
                }
                min={0}
                className="w-16 px-2 py-1.5 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-center"
                title={t("funds.goals.month_offset_hint")}
              />
              <input
                type="text"
                value={cost.label || ""}
                onChange={(e) =>
                  updateCost(cost.id, { label: e.target.value })
                }
                placeholder={t("funds.goals.cost_label_placeholder")}
                className="flex-1 px-2 py-1.5 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900"
              />
              <input
                type="number"
                value={cost.amount}
                onChange={(e) =>
                  updateCost(cost.id, {
                    amount: parseFloat(e.target.value) || 0,
                  })
                }
                step="0.01"
                className="w-28 px-2 py-1.5 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-right font-mono"
                title={t("funds.goals.amount_hint")}
              />
              <button
                onClick={() => removeCost(cost.id)}
                className="text-slate-400 hover:text-rose-500 shrink-0"
              >
                <Trash2 size={13} />
              </button>
            </div>
          ))}
        </div>
      </div>

      <textarea
        value={scenario.notes || ""}
        onChange={(e) => onChange({ ...scenario, notes: e.target.value })}
        placeholder={t("funds.goals.notes_placeholder")}
        rows={2}
        className="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 resize-none"
      />
    </div>
  );
};

export default ScenarioCard;
