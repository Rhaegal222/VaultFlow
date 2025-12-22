import React from "react";
import { ListPlus, Plus, Trash2 } from "lucide-react";
import { UserProfile, SubscriptionItem, Frequency } from "../../../types";
import { RecurrenceInput } from "./RecurrenceInput";
import { InputCurrency } from "./UIComponents";
import { formatCurrency } from "../../../services/financeService";
import { useTranslation } from "react-i18next";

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

  return (
    <div className="space-y-6 animate-in slide-in-from-right-4 fade-in duration-300">
      {/* ITEMIZED LIFESTYLE & SUBSCRIPTIONS */}
      <div className="bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
        <div className="flex justify-between items-center mb-4">
          <h3 className="text-lg font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2">
            <ListPlus size={20} className="text-blue-500" />{" "}
            {t("config.budget.subs_title")}
          </h3>
          <button
            onClick={addSubscription}
            className="text-xs bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-600 dark:text-slate-300 px-3 py-1.5 rounded-lg flex items-center gap-1 transition-colors font-medium"
          >
            <Plus size={14} /> {t("config.budget.add_sub")}
          </button>
        </div>

        <div className="space-y-4 mb-6">
          {profile.lifestyle.subscriptions?.map((sub) => (
            <div key={sub.id} className="flex gap-3 items-start group">
              <input
                value={sub.name}
                onChange={(e) => updateSubscriptionName(sub.id, e.target.value)}
                className="flex-1 bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-sm focus:border-blue-500 transition-colors"
                placeholder="Nome Servizio (es. Spotify)"
              />

              {/* UNIVERSAL RECURRENCE INPUT */}
              <RecurrenceInput
                amount={sub.cost}
                frequency={sub.frequency}
                onChange={(updates) =>
                  updateSubscriptionRecurrence(sub.id, updates)
                }
              />

              {/* Delete button: mt-2 to align with input height */}
              <button
                onClick={() => removeSubscription(sub.id)}
                className="p-2 text-slate-300 hover:text-rose-500 transition-colors mt-0.5"
              >
                <Trash2 size={16} />
              </button>
            </div>
          ))}
          {(!profile.lifestyle.subscriptions ||
            profile.lifestyle.subscriptions.length === 0) && (
            <p className="text-sm text-slate-400 italic">
              Nessun costo fisso inserito.
            </p>
          )}
        </div>

        <div className="pt-4 border-t border-slate-200 dark:border-slate-800">
          <InputCurrency
            label={t("config.budget.daily_budget")}
            value={profile.lifestyle.dailyBudget}
            onChange={(v: number) =>
              onUpdateProfile({
                ...profile,
                lifestyle: { ...profile.lifestyle, dailyBudget: v },
              })
            }
          />
          <p className="text-xs text-slate-500 mt-1">
            {t("config.budget.variable_monthly_est")}:{" "}
            <span className="font-mono font-bold text-slate-700 dark:text-slate-300">
              {formatCurrency(
                profile.lifestyle.dailyBudget * 30,
                i18n.language
              )}
            </span>{" "}
            (stima su 30gg)
          </p>
        </div>
      </div>
    </div>
  );
};
