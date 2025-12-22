import React from "react";
import { useTranslation } from "react-i18next";
import { CheckCircle2, Circle, ArrowRight, Play } from "lucide-react";
import { useStrategy } from "../../hooks/useStrategy";
import { useFinance } from "../../context/FinanceContext";
import { formatCurrency } from "../../services/financeService";

const StrategyCard: React.FC = () => {
  const { t, i18n } = useTranslation();
  const { viewMonth, activeYear } = useFinance();
  const { activeStrategy, getStepAmount, executeStep } = useStrategy();

  if (!activeStrategy) return null;

  const completedSteps = activeStrategy.steps.filter(
    (s) => s.isCompleted
  ).length;
  const totalSteps = activeStrategy.steps.length;
  const progress =
    totalSteps > 0 ? Math.round((completedSteps / totalSteps) * 100) : 0;

  const monthName = new Date(activeYear, viewMonth).toLocaleString(
    i18n.language,
    { month: "long" }
  );
  const capitalizedMonth =
    monthName.charAt(0).toUpperCase() + monthName.slice(1);

  const handleAction = (stepId: string) => {
    executeStep(activeStrategy.id, stepId);
  };

  return (
    <div className="bg-white dark:bg-slate-900 rounded-2xl p-6 text-slate-900 dark:text-white shadow-sm dark:shadow-xl border border-slate-100 dark:border-slate-800 relative overflow-hidden transition-all duration-300">
      {/* Background Glow */}
      <div className="absolute top-0 right-0 w-64 h-64 bg-blue-500/5 dark:bg-blue-500/10 rounded-full blur-3xl -translate-y-1/2 translate-x-1/2 pointer-events-none" />

      {/* Header */}
      <div className="flex justify-between items-start mb-8 relative z-10">
        <div>
          <h3 className="text-xl font-bold text-slate-900 dark:text-white mb-1">
            {activeStrategy.name}
          </h3>
          <p className="text-slate-500 dark:text-slate-400 text-sm font-medium">
            Protocollo {capitalizedMonth} {activeYear}
          </p>
        </div>
        <div className="text-right">
          <span className="text-3xl font-bold text-emerald-600 dark:text-emerald-500">
            {progress}%
          </span>
        </div>
      </div>

      {/* Steps List */}
      <div className="relative space-y-8 z-10">
        {/* Vertical Line */}
        <div className="absolute left-[11px] top-2 bottom-2 w-0.5 bg-slate-100 dark:bg-slate-800 -z-10" />

        {activeStrategy.steps.map((step, index) => {
          const amount = getStepAmount(step);
          const isTransfer = step.type === "TRANSFER";

          return (
            <div key={step.id} className="flex gap-4 group">
              {/* Icon / Bullet */}
              <div className="mt-1 relative">
                {step.isCompleted ? (
                  <div className="w-6 h-6 rounded-full bg-white dark:bg-slate-900 border-2 border-slate-200 dark:border-slate-600 flex items-center justify-center text-slate-400 dark:text-slate-500">
                    <CheckCircle2 size={16} />
                  </div>
                ) : (
                  <div className="w-6 h-6 rounded-full bg-white dark:bg-slate-900 border-2 border-slate-200 dark:border-slate-600 group-hover:border-emerald-500 transition-colors flex items-center justify-center">
                    <Circle size={10} className="text-transparent" />
                  </div>
                )}
              </div>

              {/* Content */}
              <div className="flex-1">
                <div className="flex justify-between items-start">
                  <h4
                    className={`font-bold text-base ${
                      step.isCompleted
                        ? "text-slate-400 dark:text-slate-500"
                        : "text-slate-900 dark:text-white"
                    }`}
                  >
                    {step.label}
                  </h4>
                  <span
                    className={`font-mono font-bold ${
                      step.isCompleted
                        ? "text-slate-300 dark:text-slate-600"
                        : "text-slate-900 dark:text-white"
                    }`}
                  >
                    {formatCurrency(amount, i18n.language)}
                  </span>
                </div>
                <p
                  className={`text-sm mt-1 ${
                    step.isCompleted
                      ? "text-slate-300 dark:text-slate-600"
                      : "text-slate-500 dark:text-slate-400"
                  }`}
                >
                  {step.description}
                </p>

                {/* Action Button */}
                {!step.isCompleted && (
                  <button
                    onClick={() => handleAction(step.id)}
                    className="mt-3 text-xs font-bold uppercase tracking-wider flex items-center gap-1.5 text-amber-600 dark:text-amber-500 hover:text-amber-500 dark:hover:text-amber-400 transition-colors"
                  >
                    <ArrowRight size={14} />
                    {isTransfer
                      ? t("strategy.actions.execute")
                      : t("strategy.actions.verify")}
                  </button>
                )}
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
};

export default StrategyCard;
