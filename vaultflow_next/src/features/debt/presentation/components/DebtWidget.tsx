"use client";

import React, { useEffect } from "react";
import { useTranslation } from "react-i18next";
import { CreditCard, ArrowRight } from "lucide-react";
import { Link } from "@/core/routing";
import { useDebt } from "../../application/useDebt";
import { formatCurrency } from "../../../../shared/utils";
import { usePrivacy } from "@context/PrivacyContext";
import WidgetCard from "../../../../components/modules/dashboard/WidgetCard";
import { useFeatureValidation } from "../../../../core/validation/useFeatureValidation";

const DebtWidget = () => {
  const { debts, getTotalMonthlyDebtMetrics } = useDebt();
  const { t, i18n } = useTranslation();
  const { isPrivacyMode } = usePrivacy();
  const { setValidationResult } = useFeatureValidation("debt");

  // Local state
  const totalDebt = debts.reduce((acc, d) => acc + d.remainingAmount, 0);
  const monthlyImpact = getTotalMonthlyDebtMetrics();

  useEffect(() => {
    // Basic validation
    setValidationResult({
      isValid: true,
      issues: [],
    });
  }, [setValidationResult]);

  return (
    <WidgetCard
      title={t("debt.title", "Gestioni Rate")}
      subtitle={`${debts.length} ${t("debt.active_loans", "impegni attivi")}`}
      icon={<CreditCard size={20} />}
      iconClassName="bg-amber-100 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400"
      glowColor="amber"
      detailsLink="/debt"
      metric={formatCurrency(
        monthlyImpact,
        i18n.language,
        "EUR",
        isPrivacyMode
      )}
      metricLabel={t("dashboard.monthly_impact", "IMPATTO MENSILE")}
    >
      <div className="flex-1 flex flex-col justify-center space-y-4 pt-2">
        {/* Total Value */}
        <div className="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 flex justify-between items-center">
          <span className="text-xs font-bold text-slate-500 uppercase">
            {t("debt.total_remaining", "Residuo Totale")}
          </span>
          <span className="font-bold text-slate-700 dark:text-slate-300">
            {formatCurrency(totalDebt, i18n.language, "EUR", isPrivacyMode)}
          </span>
        </div>
      </div>
    </WidgetCard>
  );
};

export default DebtWidget;
