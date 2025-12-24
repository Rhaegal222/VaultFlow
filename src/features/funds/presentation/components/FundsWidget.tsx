import React from "react";
import { useTranslation } from "react-i18next";
import { PiggyBank, Target, ArrowRight } from "lucide-react";
import { useFunds } from "../../application/useFunds";
import { formatCurrency } from "../../../../shared/utils";
import Card from "../../../../components/ui/Card";
import { Link } from "react-router-dom";

const FundsWidget = () => {
  const { funds, getFundBalance } = useFunds();
  const { t, i18n } = useTranslation();

  // Compute Stats
  const totalAllocated = funds.reduce(
    (acc, fund) => acc + getFundBalance(fund.id),
    0
  );
  const totalTarget = funds.reduce((acc, fund) => acc + fund.targetAmount, 0);
  const progress = totalTarget > 0 ? (totalAllocated / totalTarget) * 100 : 0;
  const clampedProgress = Math.min(progress, 100);

  return (
    <Card className="h-full flex flex-col">
      <div className="flex justify-between items-center mb-6">
        <div className="flex items-center gap-3">
          <div className="p-2 bg-pink-100 dark:bg-pink-900/30 rounded-lg text-pink-600 dark:text-pink-400">
            <PiggyBank size={20} />
          </div>
          <div>
            <h3 className="font-bold text-slate-800 dark:text-white">
              {t("sidebar.funds_goals", "Fondi & Obiettivi")}
            </h3>
            <p className="text-xs text-slate-500">
              {funds.length} {t("dashboard.active_funds", "fondi attivi")}
            </p>
          </div>
        </div>
        <Link
          to="/funds"
          className="text-xs font-bold text-emerald-500 hover:text-emerald-400 flex items-center gap-1"
        >
          {t("common.details", "Dettagli")} <ArrowRight size={14} />
        </Link>
      </div>

      <div className="flex-1 flex flex-col justify-center space-y-6">
        <div className="grid grid-cols-2 gap-4">
          <div className="space-y-1">
            <span className="text-[10px] uppercase font-bold text-slate-400 flex items-center gap-1">
              <PiggyBank size={12} /> {t("common.current", "Attuale")}
            </span>
            <p className="text-xl font-bold text-slate-800 dark:text-white">
              {formatCurrency(totalAllocated, i18n.language)}
            </p>
          </div>
          <div className="space-y-1 text-right">
            <span className="text-[10px] uppercase font-bold text-slate-400 flex items-center gap-1 justify-end">
              <Target size={12} /> {t("common.target", "Obiettivo")}
            </span>
            <p className="text-xl font-bold text-slate-400">
              {formatCurrency(totalTarget, i18n.language)}
            </p>
          </div>
        </div>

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
    </Card>
  );
};

export default FundsWidget;
