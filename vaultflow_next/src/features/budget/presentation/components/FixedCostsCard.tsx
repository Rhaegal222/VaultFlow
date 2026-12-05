"use client";

import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import {
  CalendarClock,
  Plus,
  CreditCard,
  Wifi,
  Tv,
  Music,
  Phone,
  Cloud,
  Gamepad2,
  Newspaper,
  Headphones,
  MonitorPlay,
  Smartphone,
  FileText,
  Zap,
  Globe,
} from "lucide-react";
import {
  SiSpotify,
  SiNetflix,
  SiApple,
  SiGoogledrive,
  SiYoutube,
  SiDropbox,
  SiNotion,
  SiFigma,
  SiPlaystation,
  SiSteam,
  SiTwitch,
} from "react-icons/si";
// SiAmazonprime / SiAdobe / SiNintendoswitch were removed from react-icons 5.x
// (they were undefined at runtime in the Vite build): replaced with equivalents.
import { FaAmazon } from "react-icons/fa";
import { FaGamepad } from "react-icons/fa6";
import { Palette } from "lucide-react";
import { ConfigurationCard } from "@/core/ui/ConfigurationCard";
import { Button } from "@/core/ui";
import { formatCurrency, normalizeToMonthly } from "@/shared/utils";
import i18n from "@/core/i18n";
import { useBudget } from "../../application/useBudget";
import { useDebt } from "../../../debt/application/useDebt";
import { SubscriptionItem } from "../../domain/types";
import SubscriptionModal from "./SubscriptionModal";
import { usePrivacy } from "@context/PrivacyContext";

// Helper to get brand icon based on subscription name
const getBrandIcon = (name: string) => {
  const lowerName = name.toLowerCase();

  // === BRAND ICONS (react-icons/si) ===

  // Spotify
  if (lowerName.includes("spotify"))
    return <SiSpotify size={16} color="#1DB954" />;

  // Netflix
  if (lowerName.includes("netflix"))
    return <SiNetflix size={16} color="#E50914" />;

  // Amazon Prime
  if (lowerName.includes("prime") || lowerName.includes("amazon"))
    return <FaAmazon size={16} color="#00A8E1" />;

  // Disney+ (use generic icon since SiDisneyplus doesn't exist)
  if (lowerName.includes("disney"))
    return <MonitorPlay size={16} className="text-blue-600" />;

  // YouTube
  if (lowerName.includes("youtube"))
    return <SiYoutube size={16} color="#FF0000" />;

  // Apple
  if (lowerName.includes("apple") || lowerName.includes("icloud"))
    return <SiApple size={16} color="#A2AAAD" />;

  // Google Drive
  if (lowerName.includes("google") || lowerName.includes("drive"))
    return <SiGoogledrive size={16} color="#4285F4" />;

  // Microsoft / Office 365 (use generic icon)
  if (
    lowerName.includes("microsoft") ||
    lowerName.includes("office") ||
    lowerName.includes("365")
  )
    return <FileText size={16} className="text-blue-500" />;

  // Dropbox
  if (lowerName.includes("dropbox"))
    return <SiDropbox size={16} color="#0061FF" />;

  // Adobe
  if (lowerName.includes("adobe") || lowerName.includes("creative"))
    return <Palette size={16} color="#FF0000" />;

  // Notion
  if (lowerName.includes("notion"))
    return <SiNotion size={16} color="#000000" />;

  // Figma
  if (lowerName.includes("figma")) return <SiFigma size={16} color="#F24E1E" />;

  // Gaming
  if (
    lowerName.includes("playstation") ||
    lowerName.includes("ps5") ||
    lowerName.includes("ps4")
  )
    return <SiPlaystation size={16} color="#003791" />;
  if (lowerName.includes("xbox"))
    return <Gamepad2 size={16} className="text-green-600" />;
  if (lowerName.includes("nintendo") || lowerName.includes("switch"))
    return <FaGamepad size={16} color="#E60012" />;
  if (lowerName.includes("steam")) return <SiSteam size={16} color="#171A21" />;
  if (lowerName.includes("twitch"))
    return <SiTwitch size={16} color="#9146FF" />;

  // === CATEGORY ICONS (Lucide) ===

  // Music streaming (generic)
  if (
    lowerName.includes("tidal") ||
    lowerName.includes("deezer") ||
    lowerName.includes("audible") ||
    lowerName.includes("music")
  )
    return <Headphones size={16} className="text-green-500" />;

  // Video streaming (generic)
  if (
    lowerName.includes("hbo") ||
    lowerName.includes("paramount") ||
    lowerName.includes("now tv") ||
    lowerName.includes("sky") ||
    lowerName.includes("dazn") ||
    lowerName.includes("crunchyroll")
  )
    return <MonitorPlay size={16} className="text-red-500" />;

  // Telecom / Mobile
  if (
    lowerName.includes("fastweb") ||
    lowerName.includes("tim") ||
    lowerName.includes("vodafone") ||
    lowerName.includes("iliad") ||
    lowerName.includes("wind") ||
    lowerName.includes("tre") ||
    lowerName.includes("mobile") ||
    lowerName.includes("telefon") ||
    lowerName.includes("ho.") ||
    lowerName.includes("kena") ||
    lowerName.includes("very") ||
    lowerName.includes("postemobile")
  )
    return <Phone size={16} className="text-emerald-500" />;

  // Internet / Fiber
  if (
    lowerName.includes("fibra") ||
    lowerName.includes("internet") ||
    lowerName.includes("wifi") ||
    lowerName.includes("adsl")
  )
    return <Wifi size={16} className="text-cyan-500" />;

  // Generic TV
  if (lowerName.includes("tv"))
    return <Tv size={16} className="text-purple-500" />;

  // Music generic
  if (lowerName.includes("music"))
    return <Music size={16} className="text-pink-500" />;

  // Gaming
  if (
    lowerName.includes("game") ||
    lowerName.includes("playstation") ||
    lowerName.includes("xbox") ||
    lowerName.includes("nintendo") ||
    lowerName.includes("steam") ||
    lowerName.includes("twitch")
  )
    return <Gamepad2 size={16} className="text-indigo-500" />;

  // News / Reading
  if (
    lowerName.includes("news") ||
    lowerName.includes("giornale") ||
    lowerName.includes("repubblica") ||
    lowerName.includes("corriere") ||
    lowerName.includes("kindle") ||
    lowerName.includes("medium")
  )
    return <Newspaper size={16} className="text-amber-500" />;

  // Utilities / Bills
  if (
    lowerName.includes("luce") ||
    lowerName.includes("gas") ||
    lowerName.includes("energia") ||
    lowerName.includes("enel") ||
    lowerName.includes("eni") ||
    lowerName.includes("a2a") ||
    lowerName.includes("edison")
  )
    return <Zap size={16} className="text-yellow-500" />;

  // Default: return null (will use first letter)
  return null;
};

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
    totalDebtMonthly,
  } = useBudget();
  const { debts } = useDebt();
  const { isPrivacyMode } = usePrivacy();
  const [selectedSub, setSelectedSub] = useState<SubscriptionItem | null>(null);
  const [showModal, setShowModal] = useState(false);

  // Filter active debts (remaining > 0)
  const activeDebts = debts.filter(
    (d) => d.remainingAmount > 0 && d.installmentPlan
  );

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
                  {getBrandIcon(sub.name) || sub.name.charAt(0)}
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

        {/* BNPL / Installments Section */}
        {activeDebts.length > 0 && (
          <>
            <div className="border-t border-slate-200 dark:border-slate-700 my-6" />
            <div className="flex justify-between items-center mb-4">
              <span className="text-xs font-bold text-amber-600 dark:text-amber-400 uppercase tracking-wider flex items-center gap-2">
                <CreditCard size={14} />
                {t("budget.bnpl_installments", "Rate BNPL / Finanziamenti")}
              </span>
              <span className="text-xs text-slate-500">
                {formatCurrency(
                  totalDebtMonthly,
                  i18n.language,
                  "EUR",
                  isPrivacyMode
                )}{" "}
                / {t("frequency.monthly")}
              </span>
            </div>
            <div className="space-y-3">
              {activeDebts.map((debt) => (
                <div
                  key={debt.id}
                  className="flex items-center justify-between p-3 bg-amber-50 dark:bg-amber-900/10 rounded-lg border border-amber-200 dark:border-amber-800"
                >
                  <div className="flex items-center gap-3">
                    <div className="w-8 h-8 rounded-full bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center text-amber-600 dark:text-amber-400 font-bold text-xs">
                      {debt.name.charAt(0)}
                    </div>
                    <div>
                      <p className="font-bold text-sm text-slate-700 dark:text-slate-200">
                        {debt.name}
                      </p>
                      <p className="text-[10px] text-slate-500">
                        {debt.installmentPlan?.paidInstallments || 0}/
                        {debt.installmentPlan?.totalInstallments || 0}{" "}
                        {t("budget.installments", "rate")}
                      </p>
                    </div>
                  </div>
                  <div className="text-right">
                    <p className="font-mono font-bold text-amber-600 dark:text-amber-400">
                      {formatCurrency(
                        debt.installmentPlan?.amountPerInstallment || 0,
                        i18n.language,
                        "EUR",
                        isPrivacyMode
                      )}
                    </p>
                    <p className="text-[9px] text-slate-400">
                      / {t("frequency.monthly").toLowerCase()}
                    </p>
                  </div>
                </div>
              ))}
            </div>
          </>
        )}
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
