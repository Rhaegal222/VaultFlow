import React, { useState } from "react";
import { useFinance } from "../context/FinanceContext";
import { useTranslation } from "react-i18next";
import {
  ShoppingBasket,
  CreditCard,
  Plus,
  Trash2,
  CalendarClock,
  Wallet,
  ArrowRight,
} from "lucide-react";
import Card from "../components/ui/Card";
import { ConfigurationCard } from "../components/ui/ConfigurationCard";
import { formatCurrency, normalizeToMonthly } from "../services/financeService";
import { BudgetCategory, SubscriptionItem, Frequency } from "../types";
import { CURRENCIES } from "../components/ui/CurrencySelector";

const Budget = () => {
  const { configuration, updateConfiguration } = useFinance();
  const { t, i18n } = useTranslation();
  const { profile, currency } = configuration;
  const { lifestyle } = profile;

  const currencySymbol =
    CURRENCIES.find((c) => c.code === currency)?.symbol || "€";

  // Local state for new inputs
  const [newCategoryName, setNewCategoryName] = useState("");
  const [newCategoryAmount, setNewCategoryAmount] = useState("");
  const [newCategoryFrequency, setNewCategoryFrequency] =
    useState<Frequency>("WEEKLY");

  const [newSubName, setNewSubName] = useState("");
  const [newSubCost, setNewSubCost] = useState("");
  const [newSubFrequency, setNewSubFrequency] = useState<Frequency>("MONTHLY");

  // ACTIONS

  const addCategory = () => {
    if (!newCategoryName || !newCategoryAmount) return;
    const newItem: BudgetCategory = {
      id: crypto.randomUUID(),
      name: newCategoryName,
      amount: Number(newCategoryAmount),
      frequency: newCategoryFrequency,
      icon: "shopping-bag", // Default
    };
    const updatedProfile = { ...profile };
    updatedProfile.lifestyle.budgetCategories = [
      ...(updatedProfile.lifestyle.budgetCategories || []),
      newItem,
    ];
    updateConfiguration({ profile: updatedProfile });
    setNewCategoryName("");
    setNewCategoryAmount("");
    setNewCategoryFrequency("WEEKLY");
  };

  const removeCategory = (id: string) => {
    const updatedProfile = { ...profile };
    updatedProfile.lifestyle.budgetCategories =
      updatedProfile.lifestyle.budgetCategories.filter((c) => c.id !== id);
    updateConfiguration({ profile: updatedProfile });
  };

  const addSubscription = () => {
    if (!newSubName || !newSubCost) return;
    const newItem: SubscriptionItem = {
      id: crypto.randomUUID(),
      name: newSubName,
      cost: Number(newSubCost),
      frequency: newSubFrequency,
      isShared: false,
    };
    const updatedProfile = { ...profile };
    updatedProfile.lifestyle.subscriptions = [
      ...(updatedProfile.lifestyle.subscriptions || []),
      newItem,
    ];
    updateConfiguration({ profile: updatedProfile });
    setNewSubName("");
    setNewSubCost("");
    setNewSubFrequency("MONTHLY");
  };

  const removeSubscription = (id: string) => {
    const updatedProfile = { ...profile };
    updatedProfile.lifestyle.subscriptions =
      updatedProfile.lifestyle.subscriptions.filter((s) => s.id !== id);
    updateConfiguration({ profile: updatedProfile });
  };

  // CALCULATIONS
  const totalVariableMonthly = (lifestyle.budgetCategories || []).reduce(
    (acc, cat) => acc + normalizeToMonthly(cat.amount, cat.frequency),
    0
  );

  const totalSubsMonthly = (lifestyle.subscriptions || []).reduce(
    (acc, sub) => acc + normalizeToMonthly(sub.cost, sub.frequency),
    0
  );

  const totalMonthly = totalVariableMonthly + totalSubsMonthly;

  const getFrequencyLabel = (freq: Frequency) => {
    switch (freq) {
      case "WEEKLY":
        return t("frequency.weekly") || "Settimana"; // Fallback if trans missing
      case "MONTHLY":
        return t("frequency.monthly") || "Mese";
      case "ANNUAL":
        return t("frequency.annual") || "Anno";
      default:
        return freq;
    }
  };

  return (
    <div className="space-y-6 animate-in fade-in duration-500 pb-20">
      {/* Header */}
      <div className="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-800 dark:text-white">
            {t("budget.title")}
          </h2>
          <p className="text-slate-500 dark:text-slate-400 text-sm">
            {t("budget.subtitle")}
          </p>
        </div>
        <div className="bg-emerald-500/10 dark:bg-emerald-900/20 px-4 py-2 rounded-xl border border-emerald-500/20">
          <p className="text-[10px] uppercase font-bold text-emerald-600 dark:text-emerald-400 mb-0.5">
            {t("budget.total_monthly")}
          </p>
          <p className="text-2xl font-mono font-bold text-emerald-600 dark:text-emerald-400">
            {formatCurrency(totalMonthly, i18n.language, currency)}
          </p>
        </div>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {/* VARIABLE COSTS */}
        <ConfigurationCard
          icon={<ShoppingBasket className="text-blue-500" size={24} />}
          title={t("budget.variable_costs")}
          subtitle={`${formatCurrency(
            totalVariableMonthly,
            i18n.language,
            currency
          )} / ${t("frequency.monthly")}`}
          topRightValue={formatCurrency(
            totalVariableMonthly,
            i18n.language,
            currency
          )}
          topRightLabel={t("budget.total_monthly")}
          topRightValueClassName="text-emerald-900 dark:text-emerald-400"
        >
          <div className="space-y-4">
            {(lifestyle.budgetCategories || []).map((cat) => (
              <div
                key={cat.id}
                className="flex items-center justify-between p-3 bg-slate-50 dark:bg-slate-900 rounded-lg border border-slate-100 dark:border-slate-800"
              >
                <div className="flex items-center gap-3">
                  <div className="w-8 h-8 rounded-full bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center text-blue-600 dark:text-blue-400 font-bold text-xs">
                    {cat.name.charAt(0)}
                  </div>
                  <div>
                    <p className="font-bold text-sm text-slate-700 dark:text-slate-200">
                      {cat.name}
                    </p>
                    <p className="text-[10px] text-slate-500 uppercase">
                      Sets:{" "}
                      {formatCurrency(cat.amount, i18n.language, currency)} /{" "}
                      {getFrequencyLabel(cat.frequency)}
                    </p>
                  </div>
                </div>
                <div className="flex items-center gap-4">
                  <div className="text-right">
                    <p className="font-mono font-bold text-slate-700 dark:text-slate-300">
                      {formatCurrency(
                        normalizeToMonthly(cat.amount, cat.frequency),
                        i18n.language,
                        currency
                      )}
                    </p>
                    <p className="text-[9px] text-slate-400">
                      / {t("frequency.monthly").toLowerCase()}
                    </p>
                  </div>
                  <button
                    onClick={() => removeCategory(cat.id)}
                    className="text-slate-400 hover:text-rose-500 transition-colors"
                  >
                    <Trash2 size={16} />
                  </button>
                </div>
              </div>
            ))}
          </div>

          {/* Add New Category */}
          <div className="pt-4 border-t border-slate-100 dark:border-slate-800">
            <div className="grid grid-cols-[1fr_80px_90px_auto] gap-2">
              <input
                placeholder={t("budget.new_category_name")}
                className="bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-sm outline-none focus:border-blue-500"
                value={newCategoryName}
                onChange={(e) => setNewCategoryName(e.target.value)}
              />
              <div className="relative">
                <span className="absolute left-3 top-2.5 text-slate-400 text-xs font-bold">
                  {currencySymbol}
                </span>
                <input
                  type="number"
                  placeholder="0.00"
                  className="w-full bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg pl-7 pr-3 py-2 text-sm outline-none focus:border-blue-500 text-right font-mono"
                  value={newCategoryAmount}
                  onChange={(e) => setNewCategoryAmount(e.target.value)}
                />
              </div>
              <select
                className="bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg px-2 py-2 text-[10px] font-bold outline-none focus:border-blue-500"
                value={newCategoryFrequency}
                onChange={(e) =>
                  setNewCategoryFrequency(e.target.value as Frequency)
                }
              >
                <option value="WEEKLY">
                  {t("frequency.weekly") || "Settimana"}
                </option>
                <option value="MONTHLY">
                  {t("frequency.monthly") || "Mese"}
                </option>
                <option value="ANNUAL">
                  {t("frequency.annual") || "Anno"}
                </option>
              </select>
              <button
                onClick={addCategory}
                disabled={!newCategoryName || !newCategoryAmount}
                className="p-2 bg-blue-600 text-white rounded-lg hover:bg-blue-500 disabled:opacity-50 disabled:cursor-not-allowed"
              >
                <Plus size={20} />
              </button>
            </div>
            <p className="text-[10px] text-slate-400 mt-2 text-center">
              {t("budget.weekly_budget")}
            </p>
          </div>
        </ConfigurationCard>

        {/* SUBSCRIPTIONS */}
        <ConfigurationCard
          icon={<CalendarClock className="text-purple-500" size={24} />}
          title={t("budget.fixed_costs")}
          subtitle={`${formatCurrency(
            totalSubsMonthly,
            i18n.language,
            currency
          )} / ${t("frequency.monthly")}`}
          topRightValue={formatCurrency(
            totalSubsMonthly,
            i18n.language,
            currency
          )}
          topRightLabel={t("budget.total_monthly")}
          topRightValueClassName="text-emerald-900 dark:text-emerald-400"
        >
          <div className="space-y-4">
            {(lifestyle.subscriptions || []).map((sub) => (
              <div
                key={sub.id}
                className="flex items-center justify-between p-3 bg-slate-50 dark:bg-slate-900 rounded-lg border border-slate-100 dark:border-slate-800"
              >
                <div className="flex items-center gap-3">
                  <div className="w-8 h-8 rounded-full bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center text-purple-600 dark:text-purple-400 font-bold text-xs">
                    {sub.name.charAt(0)}
                  </div>
                  <div>
                    <p className="font-bold text-sm text-slate-700 dark:text-slate-200">
                      {sub.name}
                    </p>
                    <p className="text-[10px] text-slate-500 uppercase">
                      {getFrequencyLabel(sub.frequency)}
                    </p>
                  </div>
                </div>
                <div className="flex items-center gap-4">
                  <div className="text-right">
                    <p className="font-mono font-bold text-slate-700 dark:text-slate-300">
                      {formatCurrency(sub.cost, i18n.language, currency)}
                    </p>
                  </div>
                  <button
                    onClick={() => removeSubscription(sub.id)}
                    className="text-slate-400 hover:text-rose-500 transition-colors"
                  >
                    <Trash2 size={16} />
                  </button>
                </div>
              </div>
            ))}
          </div>

          {/* Add New Subscription */}
          <div className="pt-4 border-t border-slate-100 dark:border-slate-800">
            <div className="grid grid-cols-[1fr_80px_90px_auto] gap-2">
              <input
                placeholder={t("budget.add_subscription")}
                className="bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-2 text-sm outline-none focus:border-purple-500"
                value={newSubName}
                onChange={(e) => setNewSubName(e.target.value)}
              />
              <div className="relative">
                <span className="absolute left-3 top-2.5 text-slate-400 text-xs font-bold">
                  {currencySymbol}
                </span>
                <input
                  type="number"
                  placeholder="0.00"
                  className="w-full bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg pl-7 pr-3 py-2 text-sm outline-none focus:border-purple-500 text-right font-mono"
                  value={newSubCost}
                  onChange={(e) => setNewSubCost(e.target.value)}
                />
              </div>
              <select
                className="bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg px-2 py-2 text-[10px] font-bold outline-none focus:border-purple-500"
                value={newSubFrequency}
                onChange={(e) =>
                  setNewSubFrequency(e.target.value as Frequency)
                }
              >
                <option value="MONTHLY">{t("frequency.monthly")}</option>
                <option value="ANNUAL">{t("frequency.annual")}</option>
              </select>
              <button
                onClick={addSubscription}
                disabled={!newSubName || !newSubCost}
                className="p-2 bg-purple-600 text-white rounded-lg hover:bg-purple-500 disabled:opacity-50 disabled:cursor-not-allowed"
              >
                <Plus size={20} />
              </button>
            </div>
          </div>
        </ConfigurationCard>
      </div>
    </div>
  );
};

export default Budget;
