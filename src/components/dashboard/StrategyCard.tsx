import React from "react";
import { useTranslation } from "react-i18next";
import {
  CheckCircle2,
  Circle,
  ArrowRight,
  Lock,
  Eye,
  ArrowRightLeft,
} from "lucide-react";
import { useStrategy } from "../../hooks/useStrategy";
import { useFinance } from "../../context/FinanceContext";
import { formatCurrency } from "../../services/financeService";

const StrategyCard: React.FC = () => {
  const { t, i18n } = useTranslation();
  const { viewMonth, activeYear, financials } = useFinance();
  const { activeStrategy, getStepAmount, executeStep, canExecuteStep } =
    useStrategy();

  if (!activeStrategy) return null;

  const isStepCompleted = (stepId: string): boolean => {
    const taskKey = `${viewMonth}_${stepId}`;
    return !!financials.monthlyTasks?.[taskKey];
  };

  // Check if previous steps are complete (for sequential validation)
  const checkProgress = (stepId: string) => isStepCompleted(stepId);

  const completedSteps = activeStrategy.steps.filter((s) =>
    isStepCompleted(s.id)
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
    executeStep(activeStrategy.id, stepId, checkProgress);
  };

  const handleUndo = (stepId: string) => {
    // Toggle back to uncompleted
    const taskKey = `${viewMonth}_${stepId}`;
    // This would need to be exposed - for now just re-execute toggles
  };

  // Step type badge colors
  const getStepBadge = (type: string) => {
    switch (type) {
      case "CHECK":
        return (
          <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400">
            <Eye size={10} /> {t("strategy.editor.types.CHECK")}
          </span>
        );
      case "TRANSFER":
        return (
          <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-amber-100 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400">
            <ArrowRightLeft size={10} /> {t("strategy.editor.types.TRANSFER")}
          </span>
        );
      default:
        return null;
    }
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
            {t("strategy.checklist_title")} {capitalizedMonth} {activeYear}
          </p>
        </div>
        <div className="text-right">
          <span className="text-3xl font-bold text-emerald-600 dark:text-emerald-500">
            {progress}%
          </span>
        </div>
      </div>

      {/* Steps List */}
      <div className="relative space-y-6 z-10 max-h-[400px] overflow-y-auto pr-2 scrollbar-thin scrollbar-thumb-slate-300 dark:scrollbar-thumb-slate-700 scrollbar-track-transparent">
        {/* Vertical Line */}
        <div className="absolute left-[11px] top-2 bottom-2 w-0.5 bg-slate-100 dark:bg-slate-800 -z-10" />

        {activeStrategy.steps.map((step, index) => {
          const amount = getStepAmount(step);
          const isTransfer = step.type === "TRANSFER";
          const completed = isStepCompleted(step.id);
          const canExecute = canExecuteStep(step.order, checkProgress);
          const isBlocked = !completed && !canExecute;

          return (
            <div key={step.id} className="flex gap-4 group">
              {/* Icon / Bullet */}
              <div className="mt-1 relative">
                {completed ? (
                  <div className="w-6 h-6 rounded-full bg-emerald-100 dark:bg-emerald-900/30 border-2 border-emerald-300 dark:border-emerald-600 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                    <CheckCircle2 size={14} />
                  </div>
                ) : isBlocked ? (
                  <div className="w-6 h-6 rounded-full bg-slate-100 dark:bg-slate-800 border-2 border-slate-300 dark:border-slate-600 flex items-center justify-center text-slate-400 dark:text-slate-500">
                    <Lock size={10} />
                  </div>
                ) : (
                  <div className="w-6 h-6 rounded-full bg-white dark:bg-slate-900 border-2 border-slate-300 dark:border-slate-600 group-hover:border-emerald-500 transition-colors flex items-center justify-center">
                    <Circle
                      size={8}
                      className="text-slate-300 dark:text-slate-600"
                    />
                  </div>
                )}
              </div>

              {/* Content */}
              <div className="flex-1">
                <div className="flex justify-between items-start gap-2">
                  <div className="flex-1">
                    <div className="flex items-center gap-2 mb-1">
                      <h4
                        className={`font-bold text-base ${
                          completed
                            ? "text-slate-400 dark:text-slate-500 line-through"
                            : isBlocked
                            ? "text-slate-400 dark:text-slate-500"
                            : "text-slate-900 dark:text-white"
                        }`}
                      >
                        {step.label}
                      </h4>
                      {getStepBadge(step.type)}
                    </div>
                    <p
                      className={`text-sm ${
                        completed
                          ? "text-slate-300 dark:text-slate-600"
                          : "text-slate-500 dark:text-slate-400"
                      }`}
                    >
                      {step.description}
                    </p>
                  </div>
                  <span
                    className={`font-mono font-bold text-right shrink-0 ${
                      completed
                        ? "text-slate-300 dark:text-slate-600"
                        : "text-slate-900 dark:text-white"
                    }`}
                  >
                    {formatCurrency(amount, i18n.language)}
                  </span>
                </div>

                {/* Action Button */}
                {!completed && (
                  <button
                    onClick={() => handleAction(step.id)}
                    disabled={isBlocked}
                    className={`mt-3 text-xs font-bold uppercase tracking-wider flex items-center gap-1.5 transition-colors ${
                      isBlocked
                        ? "text-slate-300 dark:text-slate-600 cursor-not-allowed"
                        : isTransfer
                        ? "text-amber-600 dark:text-amber-500 hover:text-amber-500 dark:hover:text-amber-400"
                        : "text-blue-600 dark:text-blue-500 hover:text-blue-500 dark:hover:text-blue-400"
                    }`}
                  >
                    {isBlocked ? (
                      <>
                        <Lock size={12} />{" "}
                        {t("strategy.actions.blocked") || "Bloccato"}
                      </>
                    ) : (
                      <>
                        <ArrowRight size={14} />
                        {isTransfer
                          ? t("strategy.actions.execute")
                          : t("strategy.actions.verify")}
                      </>
                    )}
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
