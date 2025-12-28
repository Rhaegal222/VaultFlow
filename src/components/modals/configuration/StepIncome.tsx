import React from "react";
import { Plus, Trash2, Wallet, CalendarDays } from "lucide-react";
import { IncomeSource } from "../../../types";
import {
  Button,
  Input,
  InfoBox,
  EmptyState,
  InputCurrency,
  SelectFrequency,
} from "../../../core/ui";
import { useTranslation } from "react-i18next";

interface StepIncomeProps {
  income: IncomeSource[];
  onUpdateIncome: (income: IncomeSource[]) => void;
}

export const StepIncome: React.FC<StepIncomeProps> = ({
  income,
  onUpdateIncome,
}) => {
  const { t } = useTranslation();

  const addIncome = () => {
    const newInc: IncomeSource = {
      id: crypto.randomUUID(),
      label: t("defaults.new_income", "Nuova Entrata"),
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
      {/* Header */}
      <div className="flex justify-between items-center">
        <div>
          <h3 className="text-lg font-bold text-slate-800 dark:text-white">
            {t("config.income.title", "Le tue Entrate")}
          </h3>
          <p className="text-sm text-slate-500 dark:text-slate-400">
            {t("config.income.subtitle", "Stipendio e altre fonti di reddito")}
          </p>
        </div>
        <Button
          onClick={addIncome}
          variant="primary"
          size="sm"
          icon={<Plus size={16} />}
          className="bg-emerald-600 hover:bg-emerald-500"
        >
          {t("config.income.add", "Aggiungi")}
        </Button>
      </div>

      <InfoBox>
        {t(
          "config.income.info",
          "Inserisci le tue fonti di reddito regolari. Puoi specificare sia importi mensili che annuali."
        )}
      </InfoBox>

      {/* Empty State */}
      {income.length === 0 && (
        <EmptyState
          message={t(
            "config.income.empty",
            "Nessuna entrata configurata. Aggiungine una per abilitare la strategia."
          )}
        />
      )}

      {/* Income Cards */}
      <div className="space-y-4">
        {income.map((inc) => (
          <div
            key={inc.id}
            className="bg-white dark:bg-slate-900 p-5 rounded-xl border border-slate-200 dark:border-slate-800 flex flex-col lg:flex-row gap-4 items-start lg:items-center"
          >
            {/* Icon */}
            <div className="hidden lg:flex w-12 h-12 rounded-xl bg-emerald-100 dark:bg-emerald-900/30 items-center justify-center shrink-0">
              <Wallet
                size={20}
                className="text-emerald-600 dark:text-emerald-400"
              />
            </div>

            {/* Main Content */}
            <div className="flex-1 w-full space-y-3">
              {/* Name Input */}
              <Input
                label={t("config.income.name_label", "Descrizione")}
                value={inc.label}
                onChange={(e) =>
                  updateIncome(inc.id, { label: e.target.value })
                }
                placeholder="es. Stipendio, Affitto, Freelance"
              />

              {/* Arrival Date Range */}
              <div className="flex items-center gap-4 bg-slate-100 dark:bg-slate-800/50 p-3 rounded-lg">
                <CalendarDays size={16} className="text-slate-400" />
                <span className="text-xs font-medium text-slate-500">
                  {t("config.income.arrival", "Arrivo previsto:")}
                </span>
                <div className="flex items-center gap-2">
                  <span className="text-xs text-slate-400">dal</span>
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
                    className="w-12 text-sm p-1.5 bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-center font-mono text-slate-900 dark:text-white"
                  />
                  <span className="text-xs text-slate-400">al</span>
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
                    className="w-12 text-sm p-1.5 bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg text-center font-mono text-slate-900 dark:text-white"
                  />
                  <span className="text-xs text-slate-400">del mese</span>
                </div>
              </div>
            </div>

            {/* Amount & Frequency */}
            <div className="flex gap-2 items-center w-full lg:w-auto">
              <InputCurrency
                value={inc.expectedAmount}
                onChange={(val) =>
                  updateIncome(inc.id, { expectedAmount: val })
                }
                size="sm"
                focusColor="emerald"
                className="w-28"
              />
              <SelectFrequency
                value={inc.frequency}
                onChange={(val) => updateIncome(inc.id, { frequency: val })}
                size="sm"
                focusColor="emerald"
                className="w-32"
              />
            </div>

            {/* Delete Button */}
            <Button
              onClick={() => removeIncome(inc.id)}
              variant="ghost"
              icon={<Trash2 size={18} />}
              className="text-slate-400 hover:text-rose-500 hover:bg-rose-900/20 h-10 w-10 p-0 shrink-0"
            />
          </div>
        ))}
      </div>
    </div>
  );
};
