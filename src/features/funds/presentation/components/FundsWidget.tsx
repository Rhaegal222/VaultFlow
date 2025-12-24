import React, { useEffect } from "react";
import { useTranslation } from "react-i18next";
import { PiggyBank, Target } from "lucide-react";
import { useFunds } from "../../application/useFunds";
import { formatCurrency } from "../../../../shared/utils";
import WidgetCard from "../../../../components/modules/dashboard/WidgetCard";
import { useFeatureValidation } from "../../../../core/validation/useFeatureValidation";

const FundsWidget = () => {
  const { funds, getFundBalance } = useFunds();
  const { t, i18n } = useTranslation();
  const { setValidationResult } = useFeatureValidation("funds");

  // Compute Stats
  const totalAllocated = funds.reduce(
    (acc, fund) => acc + getFundBalance(fund.id),
    0
  );
  const totalTarget = funds.reduce((acc, fund) => acc + fund.targetAmount, 0);
  const progress = totalTarget > 0 ? (totalAllocated / totalTarget) * 100 : 0;
  const clampedProgress = Math.min(progress, 100);

  // Validate state
  useEffect(() => {
    // Basic validation: Check if we have funds
    setValidationResult({
      isValid: funds.length > 0,
      issues:
        funds.length === 0
          ? [
              {
                code: "NO_FUNDS",
                message: "Nessun fondo attivo",
                severity: "info",
              },
            ]
          : [],
    });
  }, [funds, setValidationResult]);

  return (
    <WidgetCard
      title={t("sidebar.funds_goals", "Fondi & Obiettivi")}
      subtitle={`${funds.length} ${t(
        "dashboard.active_funds",
        "fondi attivi"
      )}`}
      icon={<PiggyBank size={20} />}
      iconClassName="bg-pink-100 dark:bg-pink-900/30 text-pink-600 dark:text-pink-400"
      glowColor="rose"
      detailsLink="/funds"
      metric={formatCurrency(totalAllocated, i18n.language)}
      metricLabel={t("common.current", "Attuale")}
    >
      <div className="flex flex-col justify-center h-full space-y-6">
        {/* Target Info */}
        <div className="flex justify-between items-center text-sm">
          <span className="text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
            <Target size={14} /> {t("common.target", "Obiettivo")}
          </span>
          <span className="font-bold text-slate-700 dark:text-slate-300">
            {formatCurrency(totalTarget, i18n.language)}
          </span>
        </div>

        {/* Progress Bar */}
        <div className="space-y-2">
          <div className="flex justify-between text-xs font-medium text-slate-500">
            <span>{t("common.progress", "Completamento")}</span>
            <span>{Math.round(progress)}%</span>
          </div>
          <div className="w-full h-3 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
            <div
              className="h-full bg-gradient-to-r from-pink-500 to-rose-500 shadow-[0_0_10px_rgba(236,72,153,0.3)] transition-all duration-1000"
              style={{ width: `${clampedProgress}%` }}
            ></div>
          </div>
        </div>
      </div>
    </WidgetCard>
  );
};

export default FundsWidget;
