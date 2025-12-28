import React, { useState } from "react";
import {
  PiggyBank,
  Plus,
  ChevronDown,
  ChevronRight,
  Trash2,
} from "lucide-react";
import { SinkingFund, Frequency } from "../../../types";
import {
  Button,
  Input,
  Select,
  InputCurrency,
  SelectFrequency,
  InfoBox,
} from "../../../core/ui";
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

  const addFund = () => {
    const newFund: SinkingFund = {
      id: crypto.randomUUID(),
      name: t("defaults.new_fund", "Nuovo Fondo"),
      items: [
        {
          id: crypto.randomUUID(),
          label: t("defaults.new_item", "Nuova Voce"),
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
                label: t("defaults.new_item", "Nuova Voce"),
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

  const templateOptions = Object.values(FUND_TEMPLATES).map((t) => ({
    value: t.id,
    label: t.name,
  }));

  return (
    <div className="space-y-6 animate-in slide-in-from-right-4 fade-in duration-300">
      {/* Header */}
      <div className="flex justify-between items-center">
        <div>
          <h3 className="text-lg font-bold text-slate-800 dark:text-white">
            {t("config.funds.title", "Fondi di Accumulo")}
          </h3>
          <p className="text-sm text-slate-500 dark:text-slate-400">
            {t("config.funds.subtitle", "Risparmio per spese programmate")}
          </p>
        </div>
        <div className="flex gap-2">
          <div className="w-48">
            <Select
              value=""
              placeholder={t("config.funds.select_template", "Da template...")}
              onChange={(e) => {
                if (e.target.value) addFundFromTemplate(e.target.value);
              }}
              options={templateOptions}
              size="sm"
            />
          </div>
          <Button
            onClick={addFund}
            variant="primary"
            size="sm"
            icon={<Plus size={16} />}
            className="bg-emerald-600 hover:bg-emerald-500"
          >
            {t("config.funds.add_fund", "Nuovo Fondo")}
          </Button>
        </div>
      </div>

      <InfoBox>
        {t(
          "config.funds.info",
          "I fondi di accumulo ti aiutano a risparmiare per spese ricorrenti come assicurazioni, manutenzione auto, etc."
        )}
      </InfoBox>

      {/* Funds List */}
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
                  ? "bg-slate-50 dark:bg-slate-800/50 border-emerald-500/30 ring-1 ring-emerald-500/30"
                  : "bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 hover:border-slate-300 dark:hover:border-slate-700"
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
                    className="bg-transparent font-bold text-slate-900 dark:text-white outline-none placeholder-slate-400 dark:placeholder-slate-500 w-full text-base"
                    placeholder="Nome Fondo (es. Auto)"
                  />
                </div>
                <div className="text-right px-4 border-r border-slate-200 dark:border-slate-700 hidden sm:block">
                  <p className="text-[10px] text-slate-400 uppercase font-bold tracking-wider">
                    {t("config.funds.month_total", "Totale/mese")}
                  </p>
                  <p className="text-emerald-600 dark:text-emerald-400 font-mono font-bold text-sm">
                    {formatCurrency(totalAlloc, i18n.language)}
                  </p>
                </div>
                <Button
                  onClick={(e) => {
                    e.stopPropagation();
                    removeFund(fund.id);
                  }}
                  variant="ghost"
                  icon={<Trash2 size={16} />}
                  className="text-slate-500 hover:text-rose-500 p-2 h-auto w-auto"
                />
              </div>

              {/* Expanded Items */}
              {isExpanded && (
                <div className="px-6 pb-6 pt-4 border-t border-slate-200 dark:border-slate-700 animate-in fade-in slide-in-from-top-2 duration-200">
                  <div className="space-y-4 mb-6">
                    {fund.items?.map((item) => (
                      <div key={item.id} className="flex gap-3 items-start">
                        <div className="flex-1 grid grid-cols-1 md:grid-cols-2 gap-4">
                          <Input
                            label={t("common.description", "Descrizione")}
                            value={item.label}
                            onChange={(e) =>
                              updateFundItemLabel(
                                fund.id,
                                item.id,
                                e.target.value
                              )
                            }
                            placeholder="es. Bollo"
                            size="sm"
                          />
                          <div>
                            <label className="block text-[10px] uppercase font-bold text-slate-400 tracking-wider mb-1.5 ml-1">
                              {t(
                                "config.funds.cost_frequency",
                                "Costo & Frequenza"
                              )}
                            </label>
                            <div className="flex gap-2 items-center">
                              <InputCurrency
                                value={item.nominalAmount}
                                onChange={(val) =>
                                  updateFundItemRecurrence(fund.id, item.id, {
                                    amount: val,
                                  })
                                }
                                size="sm"
                                className="w-24"
                              />
                              <SelectFrequency
                                value={item.frequency}
                                onChange={(val) =>
                                  updateFundItemRecurrence(fund.id, item.id, {
                                    frequency: val,
                                  })
                                }
                                size="sm"
                                className="w-32"
                              />
                            </div>
                          </div>
                        </div>
                        <Button
                          onClick={() => removeFundItem(fund.id, item.id)}
                          variant="ghost"
                          icon={<Trash2 size={14} />}
                          className="text-slate-500 hover:text-rose-500 mt-6 p-2 h-auto w-auto"
                        />
                      </div>
                    ))}
                  </div>

                  <div className="flex justify-between items-center bg-slate-800/50 p-3 rounded-lg border border-slate-700">
                    <Button
                      onClick={() => addFundItem(fund.id)}
                      variant="ghost"
                      size="sm"
                      icon={<Plus size={14} />}
                      className="text-emerald-400 hover:text-emerald-300 font-bold uppercase tracking-wider h-auto p-1"
                    >
                      {t("config.funds.add_item", "Aggiungi Voce")}
                    </Button>

                    <div className="flex items-center gap-3">
                      <label className="text-[10px] uppercase font-bold text-slate-400">
                        {t("config.funds.current_balance", "Saldo Attuale")}
                      </label>
                      <div className="w-32">
                        <InputCurrency
                          value={fundBalances[fund.id] || 0}
                          onChange={(v) =>
                            onUpdateFundBalances({
                              ...fundBalances,
                              [fund.id]: v,
                            })
                          }
                          size="sm"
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
