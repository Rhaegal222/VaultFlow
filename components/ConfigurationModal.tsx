import React, { useState, useEffect } from "react"; // v2
import { useTranslation } from "react-i18next";
import { useFinance } from "../context/FinanceContext";
import { formatCurrency, normalizeToMonthly } from "../services/financeService";
import {
  Settings,
  Save,
  ArrowRight,
  CheckCircle2,
  RotateCcw,
  Plus,
  Trash2,
  PiggyBank,
  ChevronDown,
  ChevronRight,
  ListPlus,
  Calculator,
  CalendarClock,
  Download,
  Wallet,
} from "lucide-react";
import {
  AssetAccount,
  AssetType,
  IncomeSource,
  UserProfile,
  SinkingFund,
  FundSubItem,
  SubscriptionItem,
  Frequency,
  BudgetCategory,
} from "../types";
import { FUND_TEMPLATES, DEFAULT_BUDGET_CATEGORIES } from "../constants";
import FundTemplateModal from "./modals/FundTemplateModal";

import CurrencySelector, { CURRENCIES } from "./ui/CurrencySelector"; // Import

// ...

interface ConfigurationModalProps {
  isOpen: boolean;
  onClose: () => void;
}

// --- Universal Recurrence Input Component ---
interface RecurrenceInputProps {
  amount: number;
  frequency: Frequency;
  onChange: (updates: { amount?: number; frequency?: Frequency }) => void;
  currencySymbol?: string; // New prop
}

const RecurrenceInput: React.FC<RecurrenceInputProps> = ({
  amount,
  frequency,
  onChange,
  currencySymbol = "€", // Default fallback
}) => {
  const { configuration } = useFinance(); // We need config for global currency if not passed, but here we expect symbol
  const monthlyImpact = normalizeToMonthly(amount, frequency);
  const annualTotal = monthlyImpact * 12;

  // Logic: Show the *OTHER* value as the helper text.
  // If editing Annual, show Monthly impact.
  // If editing Monthly, show Annual total.
  // Note: formatCurrency matches global config currency by default if not passed,
  // but to be consistent with the symbol we should probably pass the code if available.
  // For now rely on global config in formatCurrency.
  const helperText =
    frequency === "ANNUAL" || frequency === "BIANNUAL"
      ? `${formatCurrency(
          monthlyImpact,
          "it-IT",
          configuration.currency
        )} / mese`
      : `${formatCurrency(
          annualTotal,
          "it-IT",
          configuration.currency
        )} / anno`;

  return (
    <div className="flex flex-col items-end gap-1">
      <div className="flex items-center gap-2">
        <div className="relative w-28">
          <span className="absolute left-3 top-2 text-slate-400 text-xs z-10 font-bold">
            {currencySymbol}
          </span>
          <input
            type="number"
            value={amount}
            onChange={(e) => onChange({ amount: Number(e.target.value) })}
            className="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg pl-7 pr-2 py-2 text-sm font-mono text-right focus:border-emerald-500 transition-colors"
          />
        </div>
        <select
          value={frequency}
          onChange={(e) => onChange({ frequency: e.target.value as Frequency })}
          className="bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg py-2 pl-2 pr-1 text-xs font-bold text-slate-600 dark:text-slate-300 focus:border-emerald-500 outline-none w-24"
        >
          <option value="WEEKLY">Settimanale</option>
          <option value="MONTHLY">Mensile</option>
          <option value="QUARTERLY">Trimestrale</option>
          <option value="ANNUAL">Annuale</option>
          <option value="BIENNIAL">Biennale</option>
        </select>
      </div>
      <div className="text-[10px] font-mono font-bold text-blue-500 dark:text-blue-400">
        {helperText}
      </div>
    </div>
  );
};

const ConfigurationModal: React.FC<ConfigurationModalProps> = ({
  isOpen,
  onClose,
}) => {
  const { t } = useTranslation();
  const {
    configuration,
    financials,
    initializeYear,
    isFirstRun,
    resetData,
    activeYear,
    updateConfiguration,
    exportSession,
  } = useFinance();
  const [step, setStep] = useState(1);

  // Temporary State
  const [localAssets, setLocalAssets] = useState<AssetAccount[]>([]);
  const [localIncome, setLocalIncome] = useState<IncomeSource[]>([]);
  const [localFunds, setLocalFunds] = useState<SinkingFund[]>([]);
  const [localProfile, setLocalProfile] = useState<UserProfile>(
    configuration.profile
  );

  const [assetBalances, setAssetBalances] = useState<Record<string, number>>(
    {}
  );
  const [fundBalances, setFundBalances] = useState<Record<string, number>>({});

  const [expandedFundId, setExpandedFundId] = useState<string | null>(null);
  const [selectedTemplateId, setSelectedTemplateId] = useState<string | null>(
    null
  );

  useEffect(() => {
    if (isOpen) {
      setLocalAssets(configuration.assets || []);
      setLocalIncome(configuration.incomeSources || []);
      setLocalFunds(configuration.sinkingFunds || []);
      setLocalProfile(JSON.parse(JSON.stringify(configuration.profile)));

      setAssetBalances(financials.assetBalances || {});
      setFundBalances(financials.fundBalances || {});
      setStep(1);
    }
  }, [isOpen, financials, configuration]);

  const handleSave = () => {
    // 1. Update Core Data
    updateConfiguration({
      assets: localAssets,
      incomeSources: localIncome,
      sinkingFunds: localFunds,
      profile: localProfile,
    });
    // 2. Init balances
    initializeYear(assetBalances, fundBalances, localProfile);

    // 3. Auto-Download Backup (Zero-Data Enforcement)
    setTimeout(() => {
      const data = exportSession();
      const currentDataToExport = {
        ...data,
        yearsData: {
          ...data.yearsData,
          [activeYear]: {
            ...data.yearsData[activeYear],
            configuration: {
              ...data.yearsData[activeYear].configuration,
              assets: localAssets,
              incomeSources: localIncome,
              sinkingFunds: localFunds,
              profile: localProfile,
            },
            financials: {
              ...data.yearsData[activeYear].financials,
              assetBalances,
              fundBalances,
            },
          },
        },
      };

      const blob = new Blob([JSON.stringify(currentDataToExport, null, 2)], {
        type: "application/json",
      });
      const url = URL.createObjectURL(blob);
      const link = document.createElement("a");
      link.href = url;
      link.download = `VaultFlow_INIT_${new Date()
        .toISOString()
        .slice(0, 10)}.json`;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    }, 500);

    onClose();
  };

  // --- Helpers ---
  const addAsset = () => {
    const newAsset: AssetAccount = {
      id: crypto.randomUUID(),
      name: "Nuovo Asset",
      type: AssetType.LIQUIDITY,
      trackingEnabled: true,
      interestConfig: { enabled: false, annualRate: 0, isCompound: false },
      balance: 0,
    };
    setLocalAssets([...localAssets, newAsset]);
    setAssetBalances({ ...assetBalances, [newAsset.id]: 0 });
  };

  const removeAsset = (id: string) => {
    setLocalAssets(localAssets.filter((a) => a.id !== id));
    const newBals = { ...assetBalances };
    delete newBals[id];
    setAssetBalances(newBals);
  };

  const addIncome = () => {
    const newInc: IncomeSource = {
      id: crypto.randomUUID(),
      label: "Nuova Entrata",
      expectedAmount: 0,
      frequency: "MONTHLY",
      isStandard: true,
      isReceived: false,
      arrivalConfig: { type: "date_range", dayStart: 1 },
    };
    setLocalIncome([...localIncome, newInc]);
  };

  const removeIncome = (id: string) => {
    setLocalIncome(localIncome.filter((i) => i.id !== id));
  };

  const addFund = () => {
    const newFund: SinkingFund = {
      id: crypto.randomUUID(),
      name: "Nuovo Fondo",
      items: [
        {
          id: crypto.randomUUID(),
          label: "Voce Base",
          monthlyAllocation: 0,
          nominalAmount: 0,
          frequency: "MONTHLY",
          isEssential: true,
        },
      ],
      targetAmount: 0,
      currentBalance: 0,
    };
    setLocalFunds([...localFunds, newFund]);
    setFundBalances({ ...fundBalances, [newFund.id]: 0 });
    setExpandedFundId(newFund.id);
  };

  const removeFund = (id: string) => {
    setLocalFunds(localFunds.filter((f) => f.id !== id));
  };

  const addFundItem = (fundId: string) => {
    setLocalFunds(
      localFunds.map((f) => {
        if (f.id === fundId) {
          return {
            ...f,
            items: [
              ...f.items,
              {
                id: crypto.randomUUID(),
                label: "Nuova voce",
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
    setLocalFunds(
      localFunds.map((f) => {
        if (f.id === fundId) {
          return { ...f, items: f.items.filter((i) => i.id !== itemId) };
        }
        return f;
      })
    );
  };

  // Generalized update for funds that handles normalization
  const updateFundItemRecurrence = (
    fundId: string,
    itemId: string,
    updates: { amount?: number; frequency?: Frequency }
  ) => {
    setLocalFunds(
      localFunds.map((f) => {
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

  const updateFundItemLabel = (
    fundId: string,
    itemId: string,
    label: string
  ) => {
    setLocalFunds(
      localFunds.map((f) => {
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

  const addSubscription = () => {
    const newSub: SubscriptionItem = {
      id: crypto.randomUUID(),
      name: "Nuovo Servizio",
      cost: 0,
      isShared: false,
      frequency: "MONTHLY",
    };
    const currentSubs = localProfile.lifestyle.subscriptions || [];
    setLocalProfile({
      ...localProfile,
      lifestyle: {
        ...localProfile.lifestyle,
        subscriptions: [...currentSubs, newSub],
      },
    });
  };

  const removeSubscription = (id: string) => {
    setLocalProfile({
      ...localProfile,
      lifestyle: {
        ...localProfile.lifestyle,
        subscriptions: localProfile.lifestyle.subscriptions.filter(
          (s) => s.id !== id
        ),
      },
    });
  };

  const updateSubscriptionRecurrence = (
    id: string,
    updates: { amount?: number; frequency?: Frequency }
  ) => {
    setLocalProfile({
      ...localProfile,
      lifestyle: {
        ...localProfile.lifestyle,
        subscriptions: localProfile.lifestyle.subscriptions.map((s) => {
          if (s.id === id) {
            return {
              ...s,
              cost: updates.amount !== undefined ? updates.amount : s.cost,
              frequency:
                updates.frequency !== undefined
                  ? updates.frequency
                  : s.frequency,
            };
          }
          return s;
        }),
      },
    });
  };

  const updateSubscriptionName = (id: string, name: string) => {
    setLocalProfile({
      ...localProfile,
      lifestyle: {
        ...localProfile.lifestyle,
        subscriptions: localProfile.lifestyle.subscriptions.map((s) =>
          s.id === id ? { ...s, name } : s
        ),
      },
    });
  };

  // Helper for deadline calculation
  const calculateMonthlyFromDeadline = (target: number, dateStr: string) => {
    if (!target || !dateStr) return 0;
    const today = new Date();
    const targetDate = new Date(dateStr);
    const months =
      (targetDate.getFullYear() - today.getFullYear()) * 12 +
      (targetDate.getMonth() - today.getMonth());
    const monthsLeft = Math.max(1, months);
    return Math.ceil(target / monthsLeft);
  };

  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
      <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-4xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        {/* Header */}
        <div className="bg-slate-50 dark:bg-slate-950 p-6 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center shrink-0">
          <div>
            <div className="flex items-center gap-4 mb-2">
              <h2 className="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <Settings className="text-emerald-500" />
                Configuratore {activeYear}
              </h2>
              <div className="w-px h-6 bg-slate-300 dark:bg-slate-700"></div>
              <CurrencySelector />
            </div>

            <div className="flex gap-2 mt-2">
              {/* Step Indicators... */}
              <StepIndicator
                num={1}
                label={t("config.steps.assets")}
                active={step === 1}
                done={step > 1}
              />
              <StepIndicator
                num={2}
                label={t("config.steps.income")}
                active={step === 2}
                done={step > 2}
              />
              <StepIndicator
                num={3}
                label={t("config.steps.lifestyle")}
                active={step === 3}
                done={step > 3}
              />
              <StepIndicator
                num={4}
                label={t("config.steps.funds")}
                active={step === 4}
                done={step > 4}
              />
            </div>
          </div>
          <button
            onClick={onClose}
            className="text-slate-500 hover:text-slate-900 dark:hover:text-white transition-colors"
          >
            &times;
          </button>
        </div>

        {/* Scrollable Content */}
        <div className="p-6 overflow-y-auto custom-scrollbar flex-1 bg-slate-50/50 dark:bg-slate-950/50">
          {/* STEP 1: ASSETS */}
          {step === 1 && (
            <div className="space-y-6 animate-in slide-in-from-right-4 fade-in duration-300">
              <div className="flex justify-between items-center">
                <h3 className="text-lg font-bold text-slate-800 dark:text-slate-200">
                  Asset & Conti
                </h3>
                <button
                  onClick={addAsset}
                  className="text-xs bg-emerald-600 hover:bg-emerald-500 text-white px-3 py-1.5 rounded-lg flex items-center gap-1"
                >
                  <Plus size={14} /> Aggiungi Asset
                </button>
              </div>

              <InfoBox>
                Definisci i tuoi conti. Questo è il primo passo per il calcolo
                del Patrimonio Netto.
              </InfoBox>

              {localAssets.length === 0 && (
                <div className="text-center py-8 text-slate-400 italic bg-white dark:bg-slate-900 rounded-xl border border-dashed border-slate-300 dark:border-slate-800">
                  Nessun asset configurato. Aggiungine uno per iniziare.
                </div>
              )}

              <div className="grid grid-cols-1 gap-4">
                {localAssets.map((asset) => (
                  <div
                    key={asset.id}
                    className="bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 flex flex-col md:flex-row gap-4 items-start md:items-center shadow-sm"
                  >
                    <div className="flex-1 w-full">
                      <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 block">
                        Nome Asset
                      </label>
                      <input
                        value={asset.name}
                        onChange={(e) =>
                          setLocalAssets(
                            localAssets.map((a) =>
                              a.id === asset.id
                                ? { ...a, name: e.target.value }
                                : a
                            )
                          )
                        }
                        className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded-lg px-3 py-2 text-sm font-medium"
                        placeholder="es. Banca Intesa"
                      />
                    </div>

                    <div className="w-full md:w-32">
                      <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 block">
                        Tipo
                      </label>
                      <select
                        value={asset.type}
                        onChange={(e) =>
                          setLocalAssets(
                            localAssets.map((a) =>
                              a.id === asset.id
                                ? { ...a, type: e.target.value as AssetType }
                                : a
                            )
                          )
                        }
                        className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded-lg px-3 py-2 text-sm"
                      >
                        <option value={AssetType.LIQUIDITY}>Liquidità</option>
                        <option value={AssetType.INVESTMENT}>
                          Investimento
                        </option>
                        <option value={AssetType.PHYSICAL}>Fisico</option>
                        <option value={AssetType.CRYPTO}>Crypto</option>
                      </select>
                    </div>

                    <div className="w-full md:w-32">
                      <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 block">
                        Saldo Attuale
                      </label>
                      <input
                        type="number"
                        value={assetBalances[asset.id] || 0}
                        onChange={(e) =>
                          setAssetBalances({
                            ...assetBalances,
                            [asset.id]: Number(e.target.value),
                          })
                        }
                        className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded-lg px-3 py-2 text-sm font-mono text-right"
                      />
                    </div>

                    <div className="flex items-center pt-6">
                      <button
                        onClick={() => removeAsset(asset.id)}
                        className="text-slate-400 hover:text-rose-500 transition-colors"
                      >
                        <Trash2 size={18} />
                      </button>
                    </div>
                  </div>
                ))}
              </div>
            </div>
          )}

          {/* STEP 2: INCOME */}
          {step === 2 && (
            <div className="space-y-6 animate-in slide-in-from-right-4 fade-in duration-300">
              <div className="flex justify-between items-center">
                <h3 className="text-lg font-bold text-slate-800 dark:text-slate-200">
                  Fonti di Reddito
                </h3>
                <button
                  onClick={addIncome}
                  className="text-xs bg-emerald-600 hover:bg-emerald-500 text-white px-3 py-1.5 rounded-lg flex items-center gap-1"
                >
                  <Plus size={14} /> Aggiungi Fonte
                </button>
              </div>

              <InfoBox>
                Usa il selettore per inserire entrate Annuali o Mensili. Il
                sistema calcolerà automaticamente la media mensile.
              </InfoBox>

              {localIncome.length === 0 && (
                <div className="text-center py-8 text-slate-400 italic bg-white dark:bg-slate-900 rounded-xl border border-dashed border-slate-300 dark:border-slate-800">
                  Nessuna fonte di reddito. Aggiungine una per abilitare la
                  strategia.
                </div>
              )}

              <div className="grid grid-cols-1 gap-4">
                {localIncome.map((inc) => (
                  <div
                    key={inc.id}
                    className="bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 flex flex-col md:flex-row gap-4 items-start md:items-center shadow-sm"
                  >
                    <div className="flex-1 w-full">
                      <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 block">
                        Descrizione
                      </label>
                      <input
                        value={inc.label}
                        onChange={(e) =>
                          setLocalIncome(
                            localIncome.map((i) =>
                              i.id === inc.id
                                ? { ...i, label: e.target.value }
                                : i
                            )
                          )
                        }
                        className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded-lg px-3 py-2 text-sm"
                        placeholder="es. Stipendio"
                      />

                      {/* Date Range Inputs */}
                      <div className="flex gap-2 mt-2">
                        <div className="flex items-center gap-1">
                          <span className="text-[10px] text-slate-500 uppercase font-bold">
                            Dal
                          </span>
                          <input
                            type="number"
                            min="1"
                            max="31"
                            value={inc.arrivalConfig?.dayStart || 1}
                            onChange={(e) =>
                              setLocalIncome(
                                localIncome.map((i) =>
                                  i.id === inc.id
                                    ? {
                                        ...i,
                                        arrivalConfig: {
                                          ...i.arrivalConfig!,
                                          dayStart: Number(e.target.value),
                                        },
                                      }
                                    : i
                                )
                              )
                            }
                            className="w-12 text-xs p-1 bg-slate-50 dark:bg-slate-950 border rounded text-center"
                          />
                        </div>
                        <div className="flex items-center gap-1">
                          <span className="text-[10px] text-slate-500 uppercase font-bold">
                            Al
                          </span>
                          <input
                            type="number"
                            min="1"
                            max="31"
                            value={inc.arrivalConfig?.dayEnd || ""}
                            placeholder="-"
                            onChange={(e) =>
                              setLocalIncome(
                                localIncome.map((i) =>
                                  i.id === inc.id
                                    ? {
                                        ...i,
                                        arrivalConfig: {
                                          ...i.arrivalConfig!,
                                          dayEnd:
                                            Number(e.target.value) || undefined,
                                        },
                                      }
                                    : i
                                )
                              )
                            }
                            className="w-12 text-xs p-1 bg-slate-50 dark:bg-slate-950 border rounded text-center"
                          />
                        </div>
                      </div>
                    </div>

                    {/* Amount Input with Calculation Logic */}
                    <div className="w-full md:w-48">
                      <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 flex justify-between">
                        <span>Importo</span>
                        <span className="text-emerald-500 font-mono">
                          {formatCurrency(inc.expectedAmount)}/m
                        </span>
                      </label>
                      <div className="flex">
                        <input
                          type="number"
                          placeholder="0"
                          value={inc.expectedAmount}
                          onChange={(e) =>
                            setLocalIncome(
                              localIncome.map((i) =>
                                i.id === inc.id
                                  ? {
                                      ...i,
                                      expectedAmount: Number(e.target.value),
                                    }
                                  : i
                              )
                            )
                          }
                          className="w-full bg-slate-100 dark:bg-slate-950 border border-r-0 border-slate-300 dark:border-slate-800 rounded-l-lg px-3 py-2 text-sm font-mono text-right"
                        />
                        <button
                          title="Dividi per 12 (Da Annuale a Mensile)"
                          onClick={() =>
                            setLocalIncome(
                              localIncome.map((i) =>
                                i.id === inc.id
                                  ? {
                                      ...i,
                                      expectedAmount: parseFloat(
                                        (i.expectedAmount / 12).toFixed(2)
                                      ),
                                    }
                                  : i
                              )
                            )
                          }
                          className="bg-slate-200 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 px-3 rounded-r-lg text-slate-500 hover:text-emerald-500"
                        >
                          <Calculator size={14} />
                        </button>
                      </div>
                    </div>

                    <div className="flex items-center pt-6">
                      <button
                        onClick={() => removeIncome(inc.id)}
                        className="text-slate-400 hover:text-rose-500 transition-colors"
                      >
                        <Trash2 size={18} />
                      </button>
                    </div>
                  </div>
                ))}
              </div>
            </div>
          )}

          {/* STEP 3: PRECISION FUNDS & LIFESTYLE */}
          {step === 3 && (
            <div className="space-y-6 animate-in slide-in-from-right-4 fade-in duration-300">
              {/* ITEMIZED LIFESTYLE & SUBSCRIPTIONS */}
              <div className="bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div className="flex justify-between items-center mb-4">
                  <h3 className="text-lg font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2">
                    <ListPlus size={20} className="text-blue-500" />{" "}
                    {t("config.lifestyle.subs_title")}
                  </h3>
                  <button
                    onClick={addSubscription}
                    className="text-xs bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-600 dark:text-slate-300 px-3 py-1.5 rounded-lg flex items-center gap-1 transition-colors font-medium"
                  >
                    <Plus size={14} /> {t("config.lifestyle.add_sub")}
                  </button>
                </div>

                <div className="space-y-4 mb-6">
                  {localProfile.lifestyle.subscriptions?.map((sub) => (
                    <div
                      key={sub.id}
                      className="flex gap-3 items-start md:items-center group"
                    >
                      <input
                        value={sub.name}
                        onChange={(e) =>
                          updateSubscriptionName(sub.id, e.target.value)
                        }
                        className="flex-1 bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-sm focus:border-blue-500 transition-colors"
                        placeholder="Nome (es. Netflix)"
                      />

                      {/* UNIVERSAL RECURRENCE INPUT */}
                      <RecurrenceInput
                        amount={sub.cost}
                        frequency={sub.frequency}
                        currencySymbol={
                          CURRENCIES.find(
                            (c) => c.code === configuration.currency
                          )?.symbol || "€"
                        }
                        onChange={(updates) =>
                          updateSubscriptionRecurrence(sub.id, updates)
                        }
                      />

                      <button
                        onClick={() => removeSubscription(sub.id)}
                        className="p-2 text-slate-300 hover:text-rose-500 transition-colors mt-1 md:mt-0"
                      >
                        <Trash2 size={16} />
                      </button>
                    </div>
                  ))}
                  {(!localProfile.lifestyle.subscriptions ||
                    localProfile.lifestyle.subscriptions.length === 0) && (
                    <p className="text-sm text-slate-400 italic">
                      Nessun costo fisso inserito.
                    </p>
                  )}
                </div>
              </div>

              {/* BUDGET CATEGORIES */}
              <div className="bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div className="flex justify-between items-center mb-4">
                  <h3 className="text-lg font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2">
                    <Wallet size={20} className="text-violet-500" />{" "}
                    {t("config.lifestyle.daily_budget")}
                  </h3>
                  <div className="text-right">
                    <p className="text-[10px] uppercase font-bold text-slate-400">
                      Totale Settimanale
                    </p>
                    <p className="font-mono font-bold text-violet-500">
                      {formatCurrency(
                        (localProfile.lifestyle.budgetCategories || []).reduce(
                          (acc, c) => acc + c.weeklyBudget,
                          0
                        )
                      )}
                    </p>
                  </div>
                </div>

                <div className="bg-slate-100 dark:bg-slate-800 p-4 rounded-xl">
                  <div className="flex justify-between items-center mb-3">
                    <h4 className="font-bold text-slate-700 dark:text-slate-300 text-sm">
                      Budget & Categorie
                    </h4>
                  </div>
                  <div className="space-y-3">
                    {localProfile.lifestyle.budgetCategories?.map((cat) => (
                      <div
                        key={cat.id}
                        className="flex items-center justify-between"
                      >
                        <div className="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-400">
                          <span>{cat.icon}</span>
                          <span>{cat.name}</span>
                        </div>
                        <RecurrenceInput
                          amount={cat.amount}
                          frequency={cat.frequency}
                          currencySymbol={
                            CURRENCIES.find(
                              (c) => c.code === configuration.currency
                            )?.symbol || "€"
                          }
                          onChange={(updates) => {
                            const newCats =
                              localProfile.lifestyle.budgetCategories.map(
                                (c) => {
                                  if (c.id === cat.id) {
                                    return {
                                      ...c,
                                      amount: updates.amount ?? c.amount,
                                      frequency:
                                        updates.frequency ?? c.frequency,
                                    };
                                  }
                                  return c;
                                }
                              );
                            setLocalProfile({
                              ...localProfile,
                              lifestyle: {
                                ...localProfile.lifestyle,
                                budgetCategories: newCats,
                              },
                            });
                          }}
                        />
                      </div>
                    ))}
                  </div>
                </div>

                <div className="mt-4 pt-4 border-t border-slate-200 dark:border-slate-800 flex justify-between items-center">
                  <p className="text-sm text-slate-500">
                    {t("config.lifestyle.variable_monthly_est")}:
                  </p>
                  <p className="font-mono font-bold text-lg text-violet-600 dark:text-violet-400">
                    {formatCurrency(
                      (localProfile.lifestyle.budgetCategories || []).reduce(
                        (acc, c) => acc + c.weeklyBudget * 4.33,
                        0
                      )
                    )}
                  </p>
                </div>
              </div>
            </div>
          )}

          {/* STEP 4: FUNDS */}
          {step === 4 && (
            <div className="space-y-6 animate-in slide-in-from-right-4 fade-in duration-300">
              <div className="bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div className="flex justify-between items-center mb-4">
                  <h3 className="text-lg font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2">
                    <PiggyBank size={20} className="text-pink-500" />{" "}
                    {t("config.funds.title")}
                  </h3>

                  {/* Template Selection Buttons - USER REQUESTED */}
                  <div className="flex items-center gap-2">
                    <button
                      onClick={addFund} // Generic / Standard Goal
                      className="text-xs bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-3 py-1.5 rounded-lg font-bold shadow-sm transition-colors"
                    >
                      + OBIETTIVO
                    </button>
                    <button
                      onClick={() => {
                        // "Obiettivo con scadenza" logic:
                        // We create a standard fund but we can pre-set the name or just emphasize it
                        addFund();
                        // If we could determine the last added fund, we could set its name or focus.
                        // But simply adding it is enough as the UI now has fields for it.
                        // The user will see the deadline field and use it.
                      }}
                      className="text-xs bg-slate-900 hover:bg-slate-800 text-white px-3 py-1.5 rounded-lg font-bold shadow-sm transition-colors"
                    >
                      + CON SCADENZA
                    </button>
                    <button
                      onClick={() => setSelectedTemplateId("travel")}
                      className="text-xs bg-blue-600 hover:bg-blue-500 text-white px-3 py-1.5 rounded-lg font-bold shadow-sm transition-colors"
                    >
                      + VIAGGIO
                    </button>
                  </div>
                </div>

                <div className="space-y-4">
                  {localFunds.map((fund) => {
                    const totalAlloc =
                      fund.items?.reduce(
                        (acc, item) => acc + (item.monthlyAllocation || 0),
                        0
                      ) || 0;
                    const isExpanded = expandedFundId === fund.id;

                    // Calculation logic for deadline in inline editor
                    // We can't easily use useEffect per item here without extracting a component.
                    // So we'll add a helper function to handle deadline change.

                    return (
                      <div
                        key={fund.id}
                        className={`rounded-xl border transition-all duration-300 ${
                          isExpanded
                            ? "bg-slate-50 dark:bg-slate-950/50 border-emerald-500/30 ring-1 ring-emerald-500/30"
                            : "bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 hover:border-slate-300 dark:hover:border-slate-700"
                        }`}
                      >
                        <div
                          className="p-4 flex items-center gap-3 cursor-pointer"
                          onClick={() =>
                            setExpandedFundId(isExpanded ? null : fund.id)
                          }
                        >
                          <button className="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors">
                            {isExpanded ? (
                              <ChevronDown size={18} />
                            ) : (
                              <ChevronRight size={18} />
                            )}
                          </button>
                          <div className="flex-1">
                            <input
                              value={fund.name}
                              onClick={(e) => e.stopPropagation()}
                              onChange={(e) =>
                                setLocalFunds(
                                  localFunds.map((f) =>
                                    f.id === fund.id
                                      ? { ...f, name: e.target.value }
                                      : f
                                  )
                                )
                              }
                              className="bg-transparent font-bold text-slate-800 dark:text-white outline-none placeholder-slate-500 w-full"
                              placeholder="Nome Fondo (es. Auto)"
                            />
                          </div>
                          <div className="text-right">
                            <p className="text-[10px] text-slate-400 uppercase font-bold tracking-wider">
                              {t("config.funds.month_total")}
                            </p>
                            <p className="text-emerald-600 dark:text-emerald-400 font-mono font-bold">
                              {formatCurrency(totalAlloc)}
                            </p>
                          </div>
                          <button
                            onClick={(e) => {
                              e.stopPropagation();
                              removeFund(fund.id);
                            }}
                            className="text-slate-400 hover:text-rose-500 ml-2 transition-colors"
                          >
                            <Trash2 size={16} />
                          </button>
                        </div>

                        {isExpanded && (
                          <div className="px-4 pb-4 border-t border-slate-200 dark:border-slate-800 mt-2 pt-2 animate-in fade-in slide-in-from-top-2">
                            {/* Deadline & Target Section */}
                            <div className="flex gap-4 mb-4 bg-slate-100 dark:bg-slate-900/50 p-3 rounded-lg">
                              <div className="flex-1">
                                <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 block">
                                  Importo Obiettivo
                                </label>
                                <div className="relative">
                                  <span className="absolute left-2 top-1.5 text-slate-400 text-xs font-bold">
                                    €
                                  </span>
                                  <input
                                    type="number"
                                    value={fund.targetAmount || ""}
                                    onChange={(e) => {
                                      const val = Number(e.target.value);
                                      // Trigger recalc if deadline exists
                                      let updatedItems = fund.items;
                                      const newDeadline = fund.deadline;

                                      if (newDeadline && val > 0) {
                                        const monthly =
                                          calculateMonthlyFromDeadline(
                                            val,
                                            newDeadline
                                          );
                                        if (updatedItems.length > 0) {
                                          updatedItems = updatedItems.map(
                                            (item, idx) =>
                                              idx === 0
                                                ? {
                                                    ...item,
                                                    nominalAmount: monthly,
                                                    monthlyAllocation: monthly,
                                                    frequency: "MONTHLY",
                                                  }
                                                : item
                                          );
                                        }
                                      }

                                      setLocalFunds(
                                        localFunds.map((f) =>
                                          f.id === fund.id
                                            ? {
                                                ...f,
                                                targetAmount: val,
                                                items: updatedItems,
                                              }
                                            : f
                                        )
                                      );
                                    }}
                                    placeholder="0"
                                    className="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-md pl-6 pr-2 py-1 text-sm font-mono text-right"
                                  />
                                </div>
                              </div>
                              <div className="flex-1">
                                <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 block">
                                  Scadenza (Opzionale)
                                </label>
                                <input
                                  type="date"
                                  value={fund.deadline || ""}
                                  onChange={(e) => {
                                    const newDeadline = e.target.value;
                                    // Handle Deadline Logic
                                    let updatedItems = fund.items;
                                    if (
                                      newDeadline &&
                                      fund.targetAmount &&
                                      fund.targetAmount > 0
                                    ) {
                                      const monthly =
                                        calculateMonthlyFromDeadline(
                                          fund.targetAmount,
                                          newDeadline
                                        );
                                      if (updatedItems.length > 0) {
                                        updatedItems = updatedItems.map(
                                          (item, idx) =>
                                            idx === 0
                                              ? {
                                                  ...item,
                                                  nominalAmount: monthly,
                                                  monthlyAllocation: monthly,
                                                  frequency: "MONTHLY",
                                                }
                                              : item
                                        );
                                      }
                                    }

                                    setLocalFunds(
                                      localFunds.map((f) =>
                                        f.id === fund.id
                                          ? {
                                              ...f,
                                              deadline: newDeadline,
                                              items: updatedItems,
                                            }
                                          : f
                                      )
                                    );
                                  }}
                                  className="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-md px-2 py-1 text-sm"
                                />
                              </div>
                            </div>

                            <div className="space-y-4 mb-3">
                              {fund.items?.map((item) => (
                                <div
                                  key={item.id}
                                  className="flex gap-2 items-start md:items-center group"
                                >
                                  <input
                                    value={item.label}
                                    onChange={(e) =>
                                      updateFundItemLabel(
                                        fund.id,
                                        item.id,
                                        e.target.value
                                      )
                                    }
                                    className="flex-1 bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-sm focus:border-emerald-500 transition-colors"
                                    placeholder="Voce (es. Bollo)"
                                  />
                                  <RecurrenceInput
                                    amount={item.nominalAmount}
                                    frequency={item.frequency}
                                    currencySymbol={
                                      CURRENCIES.find(
                                        (c) => c.code === configuration.currency
                                      )?.symbol || "€"
                                    }
                                    onChange={(updates) =>
                                      updateFundItemRecurrence(
                                        fund.id,
                                        item.id,
                                        updates
                                      )
                                    }
                                  />
                                  <button
                                    onClick={() =>
                                      removeFundItem(fund.id, item.id)
                                    }
                                    className="text-slate-300 hover:text-rose-500 transition-colors mt-2 md:mt-0"
                                  >
                                    <Trash2 size={14} />
                                  </button>
                                </div>
                              ))}
                            </div>
                            <button
                              onClick={() => addFundItem(fund.id)}
                              className="text-xs text-emerald-500 hover:text-emerald-400 flex items-center gap-1 font-bold uppercase tracking-wider"
                            >
                              <Plus size={12} /> {t("config.funds.add_item")}
                            </button>

                            <div className="mt-4 pt-3 border-t border-dashed border-slate-300 dark:border-slate-700 flex justify-end">
                              <div className="flex items-center gap-2">
                                <label className="text-[10px] uppercase font-bold text-slate-500">
                                  {t("config.funds.current_balance")}
                                </label>
                                <input
                                  type="number"
                                  value={fundBalances[fund.id] || 0}
                                  onChange={(e) =>
                                    setFundBalances({
                                      ...fundBalances,
                                      [fund.id]: Number(e.target.value),
                                    })
                                  }
                                  className="w-24 bg-transparent border-b border-slate-300 dark:border-slate-700 focus:border-emerald-500 outline-none text-sm font-mono text-right"
                                />
                              </div>
                            </div>
                          </div>
                        )}
                      </div>
                    );
                  })}
                </div>
              </div>
            </div>
          )}
        </div>

        {/* Footer Actions */}
        <div className="p-6 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 flex justify-between items-center shrink-0">
          {!isFirstRun && (
            <button
              onClick={resetData}
              className="text-xs text-rose-500 hover:text-rose-600 flex items-center gap-1 font-medium transition-colors"
            >
              <RotateCcw size={12} /> Reset App
            </button>
          )}
          <div className="flex gap-3 ml-auto">
            {step > 1 && (
              <button
                onClick={() => setStep(step - 1)}
                className="px-4 py-2 text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white font-medium transition-colors"
              >
                Indietro
              </button>
            )}
            {step < 4 ? (
              <button
                onClick={() => setStep(step + 1)}
                className="px-6 py-2 bg-slate-900 dark:bg-white text-white dark:text-slate-900 rounded-lg font-bold flex items-center gap-2 hover:opacity-90 transition-opacity"
              >
                Avanti <ArrowRight size={16} />
              </button>
            ) : (
              <button
                onClick={handleSave}
                className="px-6 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg font-bold shadow-lg shadow-emerald-500/20 flex items-center gap-2 hover:scale-[1.02] transition-transform"
              >
                <Save size={16} /> Salva & Scarica
              </button>
            )}
          </div>
        </div>
      </div>

      {/* Fund Template Configuration Modal */}
      <FundTemplateModal
        isOpen={!!selectedTemplateId}
        templateId={selectedTemplateId}
        onClose={() => setSelectedTemplateId(null)}
        onSave={(newFund) => {
          setLocalFunds([...localFunds, newFund]);
          setFundBalances({ ...fundBalances, [newFund.id]: 0 });
          setExpandedFundId(newFund.id);
          setSelectedTemplateId(null);
        }}
      />
    </div>
  );
};

const InfoBox = ({ children }: { children: React.ReactNode }) => (
  <div className="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 p-3 rounded-lg flex gap-3 text-sm text-blue-800 dark:text-blue-300 mb-2">
    <div className="mt-0.5">
      <CheckCircle2 size={16} />
    </div>
    <p className="leading-snug">{children}</p>
  </div>
);

const StepIndicator = ({ num, label, active, done }: any) => (
  <div
    className={`flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold transition-colors ${
      active
        ? "bg-emerald-500 text-white"
        : done
        ? "bg-emerald-500/20 text-emerald-600 dark:text-emerald-400"
        : "bg-slate-200 dark:bg-slate-800 text-slate-500"
    }`}
  >
    <span className="w-4 h-4 rounded-full bg-black/20 flex items-center justify-center text-[9px]">
      {done ? <CheckCircle2 size={10} /> : num}
    </span>
    {label}
  </div>
);

const InputCurrency = ({ label, value, onChange, type = "number" }: any) => (
  <div>
    <label className="text-sm font-medium text-slate-600 dark:text-slate-300 block mb-2">
      {label}
    </label>
    <div className="relative">
      {type === "number" && (
        <span className="absolute left-3 top-2.5 text-slate-400 dark:text-slate-500">
          €
        </span>
      )}
      <input
        type={type}
        className={`w-full bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg py-2 ${
          type === "number" ? "pl-8 pr-4" : "px-4"
        } text-slate-900 dark:text-white focus:ring-1 focus:ring-emerald-500 outline-none transition-colors font-medium`}
        value={value}
        onChange={(e) =>
          onChange(type === "number" ? Number(e.target.value) : e.target.value)
        }
      />
    </div>
  </div>
);

export default ConfigurationModal;
