import React from "react";
import { ListPlus, Plus, Trash2, ShoppingBag } from "lucide-react";
import {
  UserProfile,
  SubscriptionItem,
  BudgetCategory,
  Frequency,
} from "../../../types";
import { RecurrenceInput } from "./RecurrenceInput";
import { InputCurrency } from "./UIComponents";
import { formatCurrency } from "../../../services/financeService";
import { useTranslation } from "react-i18next";
import { Button } from "../../ui";

interface StepBudgetProps {
  profile: UserProfile;
  onUpdateProfile: (profile: UserProfile) => void;
}

export const StepBudget: React.FC<StepBudgetProps> = ({
  profile,
  onUpdateProfile,
}) => {
  const { t, i18n } = useTranslation();

  // --- Subscriptions Logic ---
  const addSubscription = () => {
    const newSub: SubscriptionItem = {
      id: crypto.randomUUID(),
      name: t("defaults.new_service"),
      cost: 0,
      isShared: false,
      frequency: "MONTHLY",
    };
    const currentSubs = profile.lifestyle.subscriptions || [];
    onUpdateProfile({
      ...profile,
      lifestyle: {
        ...profile.lifestyle,
        subscriptions: [...currentSubs, newSub],
      },
    });
  };

  const removeSubscription = (id: string) => {
    onUpdateProfile({
      ...profile,
      lifestyle: {
        ...profile.lifestyle,
        subscriptions: (profile.lifestyle.subscriptions || []).filter(
          (s) => s.id !== id
        ),
      },
    });
  };

  const updateSubscriptionRecurrence = (
    id: string,
    updates: { amount?: number; frequency?: Frequency }
  ) => {
    onUpdateProfile({
      ...profile,
      lifestyle: {
        ...profile.lifestyle,
        subscriptions: (profile.lifestyle.subscriptions || []).map((s) => {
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
    onUpdateProfile({
      ...profile,
      lifestyle: {
        ...profile.lifestyle,
        subscriptions: (profile.lifestyle.subscriptions || []).map((s) =>
          s.id === id ? { ...s, name } : s
        ),
      },
    });
  };

  // --- Categories Logic ---
  const addCategory = () => {
    const newCat: BudgetCategory = {
      id: crypto.randomUUID(),
      name: t("defaults.new_item"),
      amount: 0,
      frequency: "WEEKLY",
      icon: "shopping-bag",
    };
    const currentCats = profile.lifestyle.budgetCategories || [];
    onUpdateProfile({
      ...profile,
      lifestyle: {
        ...profile.lifestyle,
        budgetCategories: [...currentCats, newCat],
      },
    });
  };

  const removeCategory = (id: string) => {
    onUpdateProfile({
      ...profile,
      lifestyle: {
        ...profile.lifestyle,
        budgetCategories: (profile.lifestyle.budgetCategories || []).filter(
          (c) => c.id !== id
        ),
      },
    });
  };

  const updateCategoryRecurrence = (
    id: string,
    updates: { amount?: number; frequency?: Frequency }
  ) => {
    onUpdateProfile({
      ...profile,
      lifestyle: {
        ...profile.lifestyle,
        budgetCategories: (profile.lifestyle.budgetCategories || []).map(
          (c) => {
            if (c.id === id) {
              return {
                ...c,
                amount:
                  updates.amount !== undefined ? updates.amount : c.amount,
                frequency:
                  updates.frequency !== undefined
                    ? updates.frequency
                    : c.frequency,
              };
            }
            return c;
          }
        ),
      },
    });
  };

  const updateCategoryName = (id: string, name: string) => {
    onUpdateProfile({
      ...profile,
      lifestyle: {
        ...profile.lifestyle,
        budgetCategories: (profile.lifestyle.budgetCategories || []).map((c) =>
          c.id === id ? { ...c, name } : c
        ),
      },
    });
  };

  return (
    <div className="space-y-6 animate-in slide-in-from-right-4 fade-in duration-300">
      {/* VARIABLE COSTS */}
      <div className="bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
        <div className="flex justify-between items-center mb-4">
          <h3 className="text-lg font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2">
            <ShoppingBag size={20} className="text-blue-500" />{" "}
            {t("config.budget.categories_title")}
          </h3>
          <Button
            onClick={addCategory}
            variant="ghost"
            size="sm"
            icon={<Plus size={14} />}
            className="bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-600 dark:text-slate-300 font-medium h-auto"
          >
            {t("config.budget.add_category")}
          </Button>
        </div>

        <div className="space-y-4">
          {(profile.lifestyle.budgetCategories || []).map((cat) => (
            <div key={cat.id} className="flex gap-3 items-start group">
              <input
                value={cat.name}
                onChange={(e) => updateCategoryName(cat.id, e.target.value)}
                className="flex-1 bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-sm focus:border-blue-500 transition-colors"
                placeholder={t("budget.new_category_name")}
              />

              <RecurrenceInput
                amount={cat.amount}
                frequency={cat.frequency}
                onChange={(updates) =>
                  updateCategoryRecurrence(cat.id, updates)
                }
              />

              <Button
                onClick={() => removeCategory(cat.id)}
                variant="ghost"
                icon={<Trash2 size={16} />}
                className="p-2 text-slate-300 hover:text-rose-500 transition-colors mt-0.5 h-auto w-auto"
              />
            </div>
          ))}
          {(!profile.lifestyle.budgetCategories ||
            profile.lifestyle.budgetCategories.length === 0) && (
            <p className="text-sm text-slate-400 italic">
              {t("budget.no_categories")}
            </p>
          )}
        </div>
      </div>

      {/* FIXED COSTS (SUBSCRIPTIONS) */}
      <div className="bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
        <div className="flex justify-between items-center mb-4">
          <h3 className="text-lg font-bold text-slate-800 dark:text-white flex items-center gap-2">
            <ListPlus size={20} className="text-purple-500" />{" "}
            {t("config.budget.subs_title")}
          </h3>
          <Button
            onClick={addSubscription}
            variant="ghost"
            size="sm"
            icon={<Plus size={14} />}
            className="bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-600 dark:text-slate-300 font-medium h-auto"
          >
            {t("config.budget.add_sub")}
          </Button>
        </div>

        <div className="space-y-4">
          {profile.lifestyle.subscriptions?.map((sub) => (
            <div key={sub.id} className="flex gap-3 items-start group">
              <input
                value={sub.name}
                onChange={(e) => updateSubscriptionName(sub.id, e.target.value)}
                className="flex-1 bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-sm focus:border-blue-500 transition-colors"
                placeholder={t("defaults.new_service")}
              />

              <RecurrenceInput
                amount={sub.cost}
                frequency={sub.frequency}
                onChange={(updates) =>
                  updateSubscriptionRecurrence(sub.id, updates)
                }
              />

              <Button
                onClick={() => removeSubscription(sub.id)}
                variant="ghost"
                icon={<Trash2 size={16} />}
                className="p-2 text-slate-300 hover:text-rose-500 transition-colors mt-0.5 h-auto w-auto"
              />
            </div>
          ))}
          {(!profile.lifestyle.subscriptions ||
            profile.lifestyle.subscriptions.length === 0) && (
            <p className="text-sm text-slate-400 italic">
              {t("budget.no_subscriptions")}
            </p>
          )}
        </div>
      </div>
    </div>
  );
};
