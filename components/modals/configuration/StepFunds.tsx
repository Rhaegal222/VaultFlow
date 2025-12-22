import React, { useState } from "react";
import {
  PiggyBank,
  Plus,
  ChevronDown,
  ChevronRight,
  Trash2,
  Car,
  Sparkles,
} from "lucide-react";
import { SinkingFund, Frequency } from "../../../types";
import { RecurrenceInput } from "./RecurrenceInput";
import { InfoBox, Select } from "./UIComponents";
import { FUND_TEMPLATES } from "../../../constants";
import {
  formatCurrency,
  normalizeToMonthly,
} from "../../../services/financeService";
import { useTranslation } from "react-i18next";

interface StepFundsProps {
  funds: SinkingFund[];
  fundBalances: Record<string, number>;
  onUpdateFunds: (funds: SinkingFund[]) => void;
  onUpdateFundBalances: (balances: Record<string, number>) => void;
}

export const StepFunds: React.FC<StepFundsProps> = ({
  funds,
  fundBalances,
  onUpdateFunds,
  onUpdateFundBalances,
}) => {
  const [expandedFundId, setExpandedFundId] = useState<string | null>(null);
  const { t, i18n } = useTranslation();

  // --- Funds Logic ---
  const addFund = () => {
    const newFund: SinkingFund = {
      id: crypto.randomUUID(),
      name: t("defaults.new_fund"),
      items: [
        {
          id: crypto.randomUUID(),
          label: t("defaults.new_item"),
          monthlyAllocation: 0,
          nominalAmount: 0,
          frequency: "MONTHLY",
          isEssential: true,
        },
      ],
      targetAmount: 0,
      currentBalance: 0,
    };
    onUpdateFunds([...funds, newFund]);
    onUpdateFundBalances({ ...fundBalances, [newFund.id]: 0 });
    setExpandedFundId(newFund.id);
  };

  const addFundFromTemplate = (templateId: string) => {
    const template = FUND_TEMPLATES[templateId as keyof typeof FUND_TEMPLATES];
    if (!template) return;

    const newFund: SinkingFund = {
      id: crypto.randomUUID(),
      name: template.name,
      items: template.items.map((item) => ({
        id: crypto.randomUUID(),
        label: item.label,
        monthlyAllocation: item.monthlyAllocation,
        nominalAmount: item.nominalAmount,
        frequency: item.frequency,
        isEssential: true,
      })),
      targetAmount: 0,
      currentBalance: 0,
    };
    onUpdateFunds([...funds, newFund]);
    onUpdateFundBalances({ ...fundBalances, [newFund.id]: 0 });
    setExpandedFundId(newFund.id);
  };

  const removeFund = (id: string) => {
    onUpdateFunds(funds.filter((f) => f.id !== id));
    const newBals = { ...fundBalances };
    delete newBals[id];
    onUpdateFundBalances(newBals);
  };

  const addFundItem = (fundId: string) => {
    onUpdateFunds(
      funds.map((f) => {
        if (f.id === fundId) {
          return {
            ...f,
            items: [
              ...f.items,
              {
                id: crypto.randomUUID(),
                label: t("defaults.new_item"),
                monthlyAllocation: 0,
                nominalAmount: 0,
                frequency: "MONTHLY",
                isEssential: true,
              },
            ],
          };
        }
        return f;
      })
    );
  };

  const removeFundItem = (fundId: string, itemId: string) => {
    onUpdateFunds(
      funds.map((f) => {
        if (f.id === fundId) {
          return { ...f, items: f.items.filter((i) => i.id !== itemId) };
        }
        return f;
      })
    );
  };

  const updateFundItemRecurrence = (
    fundId: string,
    itemId: string,
    updates: { amount?: number; frequency?: Frequency }
  ) => {
    onUpdateFunds(
      funds.map((f) => {
        if (f.id === fundId) {
          const newItems = f.items.map((i) => {
            if (i.id === itemId) {
              const newAmount =
                updates.amount !== undefined ? updates.amount : i.nominalAmount;
              const newFreq =
                updates.frequency !== undefined
                  ? updates.frequency
                  : i.frequency;
              return {
                ...i,
                nominalAmount: newAmount,
                frequency: newFreq,
                monthlyAllocation: normalizeToMonthly(newAmount, newFreq),
              };
            }
            return i;
          });
          return { ...f, items: newItems };
        }
        return f;
      })
    );
  };

  const updateFundName = (id: string, name: string) => {
    onUpdateFunds(funds.map((f) => (f.id === id ? { ...f, name } : f)));
  };

  const updateFundItemLabel = (
    fundId: string,
    itemId: string,
    label: string
  ) => {
    onUpdateFunds(
      funds.map((f) => {
        if (f.id === fundId) {
          return {
            ...f,
            items: f.items.map((i) => (i.id === itemId ? { ...i, label } : i)),
          };
        }
        return f;
      })
    );
  };

  return (
    <div className="space-y-6 animate-in slide-in-from-right-4 fade-in duration-300">
      {/* ITEMIZED SINKING FUNDS */}
      <div className="flex justify-end gap-2">
        <Select
          value=""
          placeholder={t("config.funds.select_template")}
          onChange={(v: string) => {
            if (v) addFundFromTemplate(v);
          }}
          options={Object.values(FUND_TEMPLATES).map((t) => ({
            value: t.id,
            label: t.name,
          }))}
          className="w-64"
        />

        <button
          onClick={addFund}
          className="text-xs bg-emerald-600 hover:bg-emerald-500 text-white px-3 py-1.5 rounded-lg flex items-center gap-1 transition-colors font-medium shadow-sm"
        >
          <Plus size={14} /> {t("config.funds.add_fund")}
        </button>
      </div>

      <InfoBox>{t("config.funds.info")}</InfoBox>

      <div className="space-y-4">
        {funds.map((fund) => {
          const totalAlloc =
            fund.items?.reduce(
              (acc, item) => acc + (item.monthlyAllocation || 0),
              0
            ) || 0;
          const isExpanded = expandedFundId === fund.id;

          return (
            <div
              key={fund.id}
              className={`rounded-xl border transition-all duration-300 overflow-hidden ${
                isExpanded
                  ? "bg-slate-50 dark:bg-slate-950/50 border-emerald-500/30 ring-1 ring-emerald-500/30 shadow-md"
                  : "bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 hover:border-slate-300 dark:hover:border-slate-700 shadow-sm"
              }`}
            >
              {/* Fund Header */}
              <div
                className="p-4 flex items-center gap-3 cursor-pointer select-none"
                onClick={() => setExpandedFundId(isExpanded ? null : fund.id)}
              >
                <div className="text-slate-400 p-1">
                  {isExpanded ? (
                    <ChevronDown size={18} />
                  ) : (
                    <ChevronRight size={18} />
                  )}
                </div>
                <div className="flex-1">
                  <input
                    value={fund.name}
                    onClick={(e) => e.stopPropagation()}
                    onChange={(e) => updateFundName(fund.id, e.target.value)}
                    className="bg-transparent font-bold text-slate-800 dark:text-white outline-none placeholder-slate-500 w-full text-base"
                    placeholder="Nome Fondo (es. Auto)"
                  />
                </div>
                <div className="text-right px-4 border-r border-slate-200 dark:border-slate-800 hidden sm:block">
                  <p className="text-[10px] text-slate-400 uppercase font-bold tracking-wider">
                    {t("config.funds.month_total")}
                  </p>
                  <p className="text-emerald-600 dark:text-emerald-400 font-mono font-bold text-sm">
                    {formatCurrency(totalAlloc, i18n.language)}
                  </p>
                </div>
                <button
                  onClick={(e) => {
                    e.stopPropagation();
                    removeFund(fund.id);
                  }}
                  className="text-slate-300 hover:text-rose-500 transition-colors p-2"
                  title={t("common.delete")}
                >
                  <Trash2 size={16} />
                </button>
              </div>

              {/* Expanded Sub-items */}
              {isExpanded && (
                <div className="px-6 pb-6 pt-4 border-t border-slate-200 dark:border-slate-800 animate-in fade-in slide-in-from-top-2 duration-200">
                  <div className="space-y-4 mb-6">
                    {fund.items?.map((item) => (
                      <div
                        key={item.id}
                        className="flex gap-3 items-start group"
                      >
                        <div className="flex-1 grid grid-cols-1 md:grid-cols-2 gap-4">
                          <div>
                            <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 block">
                              Descrizione
                            </label>
                            <input
                              value={item.label}
                              onChange={(e) =>
                                updateFundItemLabel(
                                  fund.id,
                                  item.id,
                                  e.target.value
                                )
                              }
                              className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded-lg px-3 py-2 text-sm font-medium text-slate-900 dark:text-white focus:border-emerald-500 transition-colors outline-none h-[38px]"
                              placeholder="Voce (es. Bollo)"
                            />
                          </div>
                          <div>
                            <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 block">
                              Costo & Frequenza
                            </label>
                            <RecurrenceInput
                              amount={item.nominalAmount}
                              frequency={item.frequency}
                              onChange={(updates) =>
                                updateFundItemRecurrence(
                                  fund.id,
                                  item.id,
                                  updates
                                )
                              }
                            />
                          </div>
                        </div>
                        <button
                          onClick={() => removeFundItem(fund.id, item.id)}
                          className="text-slate-300 hover:text-rose-500 transition-colors mt-6 p-2"
                        >
                          <Trash2 size={14} />
                        </button>
                      </div>
                    ))}
                  </div>

                  <div className="flex justify-between items-center bg-slate-100 dark:bg-slate-800/20 p-3 rounded-lg border border-slate-200 dark:border-slate-800">
                    <button
                      onClick={() => addFundItem(fund.id)}
                      className="text-xs text-emerald-600 dark:text-emerald-400 hover:text-emerald-500 flex items-center gap-1.5 font-bold uppercase tracking-wider transition-colors"
                    >
                      <Plus size={14} /> {t("config.funds.add_item")}
                    </button>

                    {/* Current Balance Input */}
                    <div className="flex items-center gap-3">
                      <label className="text-[10px] uppercase font-bold text-slate-400">
                        {t("config.funds.current_balance")}
                      </label>
                      <div className="relative">
                        <span className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-xs">
                          €
                        </span>
                        <input
                          type="number"
                          value={fundBalances[fund.id] || 0}
                          onChange={(e) =>
                            onUpdateFundBalances({
                              ...fundBalances,
                              [fund.id]: Number(e.target.value),
                            })
                          }
                          className="w-32 bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded-lg pl-7 pr-3 py-1.5 text-sm font-mono text-right text-slate-900 dark:text-white focus:border-emerald-500 outline-none transition-colors h-[32px]"
                        />
                      </div>
                    </div>
                  </div>
                </div>
              )}
            </div>
          );
        })}
      </div>
    </div>
  );
};
