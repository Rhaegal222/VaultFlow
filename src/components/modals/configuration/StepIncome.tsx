import React from "react";
import { Plus, Trash2 } from "lucide-react";
import { IncomeSource, Frequency } from "../../../types";
import { InfoBox } from "./UIComponents";
import { formatCurrency } from "../../../services/financeService";
import { useTranslation } from "react-i18next";
import { RecurrenceInput } from "./RecurrenceInput";
import { Button } from "../../ui";

interface StepIncomeProps {
  income: IncomeSource[];
  onUpdateIncome: (income: IncomeSource[]) => void;
}

export const StepIncome: React.FC<StepIncomeProps> = ({
  income,
  onUpdateIncome,
}) => {
  const { t, i18n } = useTranslation();

  const addIncome = () => {
    const newInc: IncomeSource = {
      id: crypto.randomUUID(),
      label: t("defaults.new_income"),
      expectedAmount: 0,
      frequency: "MONTHLY",
      isStandard: true,
      isReceived: false,
      arrivalConfig: { type: "date_range", dayStart: 1 },
    };
    onUpdateIncome([...income, newInc]);
  };

  const removeIncome = (id: string) => {
    onUpdateIncome(income.filter((i) => i.id !== id));
  };

  const updateIncome = (id: string, updates: Partial<IncomeSource>) => {
    onUpdateIncome(income.map((i) => (i.id === id ? { ...i, ...updates } : i)));
  };

  return (
    <div className="space-y-6 animate-in slide-in-from-right-4 fade-in duration-300">
      <div className="flex justify-between items-center">
        <Button
          onClick={addIncome}
          size="sm"
          className="ml-auto bg-emerald-600 hover:bg-emerald-500 text-white"
          icon={<Plus size={14} />}
        >
          {t("config.income.add")}
        </Button>
      </div>

      <InfoBox>{t("config.income.info")}</InfoBox>

      {income.length === 0 && (
        <div className="text-center py-8 text-slate-400 italic bg-white dark:bg-slate-900 rounded-xl border border-dashed border-slate-300 dark:border-slate-800">
          {t("config.income.empty")}
        </div>
      )}

      <div className="grid grid-cols-1 gap-4">
        {income.map((inc) => (
          <div
            key={inc.id}
            className="bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 flex items-start gap-3 shadow-sm"
          >
            <div className="flex-1">
              <input
                value={inc.label}
                onChange={(e) =>
                  updateIncome(inc.id, { label: e.target.value })
                }
                className="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-sm focus:border-emerald-500 transition-colors"
                placeholder="es. Stipendio"
              />

              {/* Arrival Config (Date Range) */}
              <div className="flex gap-2 mt-2 ml-1">
                <div className="flex items-center gap-1">
                  <span className="text-[10px] text-slate-400 uppercase font-bold">
                    {t("config.income.from")}
                  </span>
                  <input
                    type="number"
                    min="1"
                    max="31"
                    value={inc.arrivalConfig?.dayStart || 1}
                    onChange={(e) =>
                      updateIncome(inc.id, {
                        arrivalConfig: {
                          ...inc.arrivalConfig!,
                          dayStart: Number(e.target.value),
                        },
                      })
                    }
                    className="w-10 text-[10px] p-0.5 bg-transparent border-b border-slate-200 dark:border-slate-800 text-center outline-none focus:border-emerald-500"
                  />
                </div>
                <div className="flex items-center gap-1">
                  <span className="text-[10px] text-slate-400 uppercase font-bold">
                    {t("config.income.to")}
                  </span>
                  <input
                    type="number"
                    min="1"
                    max="31"
                    value={inc.arrivalConfig?.dayEnd || ""}
                    placeholder="-"
                    onChange={(e) =>
                      updateIncome(inc.id, {
                        arrivalConfig: {
                          ...inc.arrivalConfig!,
                          dayEnd: Number(e.target.value) || undefined,
                        },
                      })
                    }
                    className="w-10 text-[10px] p-0.5 bg-transparent border-b border-slate-200 dark:border-slate-800 text-center outline-none focus:border-emerald-500"
                  />
                </div>
              </div>
            </div>

            {/* UNIVERSAL RECURRENCE INPUT */}
            <RecurrenceInput
              amount={inc.expectedAmount}
              frequency={inc.frequency}
              onChange={(updates) => {
                if (updates.amount !== undefined)
                  updateIncome(inc.id, { expectedAmount: updates.amount });
                if (updates.frequency)
                  updateIncome(inc.id, { frequency: updates.frequency });
              }}
            />

            {/* Delete button: mt-0.5 to align with input height */}
            <Button
              onClick={() => removeIncome(inc.id)}
              variant="ghost"
              icon={<Trash2 size={18} />}
              className="mt-0.5 text-slate-300 hover:text-rose-500 transition-colors h-auto w-auto p-2"
            />
          </div>
        ))}
      </div>
    </div>
  );
};
