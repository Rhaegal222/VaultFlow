import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import { CalendarClock, Plus } from "lucide-react";
import { ConfigurationCard } from "@/core/ui/ConfigurationCard";
import { Button } from "@/core/ui";
import { formatCurrency, normalizeToMonthly } from "@/shared/utils";
import i18n from "@/core/i18n";
import { useBudget } from "../../application/useBudget";
import { SubscriptionItem } from "../../domain/types";
import SubscriptionModal from "./SubscriptionModal";
import { usePrivacy } from "@context/PrivacyContext";

const getFrequencyLabel = (freq: string, t: any) => {
  switch (freq) {
    case "WEEKLY":
      return t("frequency.weekly");
    case "BIWEEKLY":
      return t("frequency.biweekly");
    case "MONTHLY":
      return t("frequency.monthly");
    case "QUARTERLY":
      return t("frequency.quarterly");
    case "BIANNUAL":
      return t("frequency.biannual");
    case "ANNUAL":
      return t("frequency.annual");
    case "BIENNIAL":
      return t("frequency.biennial");
    default:
      return freq;
  }
};

const FixedCostsCard = () => {
  const { t } = useTranslation();
  const {
    subscriptions,
    saveSubscription,
    deleteSubscription,
    totalSubsMonthly,
  } = useBudget();
  const { isPrivacyMode } = usePrivacy();
  const [selectedSub, setSelectedSub] = useState<SubscriptionItem | null>(null);
  const [showModal, setShowModal] = useState(false);

  const handleOpenAdd = (e: React.MouseEvent) => {
    e.stopPropagation();
    setSelectedSub(null);
    setShowModal(true);
  };

  const handleEdit = (sub: SubscriptionItem) => {
    setSelectedSub(sub);
    setShowModal(true);
  };

  return (
    <>
      <ConfigurationCard
        className="transition-colors"
        icon={<CalendarClock className="text-purple-500" size={24} />}
        title={t("budget.fixed_costs")}
        subtitle={`${formatCurrency(
          totalSubsMonthly * 12,
          i18n.language,
          "EUR",
          isPrivacyMode
        )} / ${t("frequency.annual")}`}
        topRightValue={formatCurrency(
          totalSubsMonthly,
          i18n.language,
          "EUR",
          isPrivacyMode
        )}
        topRightLabel={t("budget.total_monthly")}
        topRightValueClassName="text-emerald-900 dark:text-emerald-400"
      >
        <div className="flex justify-between items-center mb-6">
          <span className="text-xs font-bold text-slate-500 uppercase tracking-wider">
            {t("budget.recurring_fixed")}
          </span>
          <Button
            onClick={handleOpenAdd}
            icon={<Plus size={18} />}
            color="purple"
            size="md"
          >
            {t("budget.add_subscription")}
          </Button>
        </div>

        <div className="space-y-3">
          {subscriptions.map((sub) => (
            <div
              key={sub.id}
              onClick={() => handleEdit(sub)}
              className="flex items-center justify-between p-3 bg-slate-50 dark:bg-slate-900 rounded-lg border border-slate-100 dark:border-slate-800 cursor-pointer hover:border-purple-500/30 transition-all hover:shadow-sm"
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
                    {formatCurrency(sub.cost, i18n.language)} /{" "}
                    {getFrequencyLabel(sub.frequency, t)}
                  </p>
                </div>
              </div>
              <div className="text-right">
                <p className="font-mono font-bold text-slate-700 dark:text-slate-300">
                  {formatCurrency(
                    normalizeToMonthly(sub.cost, sub.frequency),
                    i18n.language
                  )}
                </p>
                <p className="text-[9px] text-slate-400">
                  / {t("frequency.monthly").toLowerCase()}
                </p>
              </div>
            </div>
          ))}
          {subscriptions.length === 0 && (
            <p className="text-center py-4 text-sm text-slate-400 italic">
              {t("budget.no_subscriptions")}
            </p>
          )}
        </div>
      </ConfigurationCard>

      <SubscriptionModal
        isOpen={showModal}
        subscription={selectedSub}
        onClose={() => setShowModal(false)}
        onSave={(sub) => {
          saveSubscription(sub);
        }}
        onDelete={deleteSubscription}
      />
    </>
  );
};

export default FixedCostsCard;
