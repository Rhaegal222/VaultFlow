import React from "react";
import { Link } from "react-router-dom";
import { useTranslation } from "react-i18next";
import {
  CheckCircle2,
  Circle,
  ArrowRight,
  Lock,
  Eye,
  ArrowRightLeft,
} from "lucide-react";
import {
  Strategy,
  StrategyStep,
  StepType,
  AmountSource,
} from "../../domain/types";
import { useStrategy } from "../../application/useStrategy";
import { useFinance } from "@context/FinanceContext";
import { formatCurrency } from "../../../../shared/utils";
import Card from "@/core/ui/Card";

// Import local translations
import { it } from "../../locales/it";
import { en } from "../../locales/en";
import i18n from "../../../../core/i18n";

// Extend i18n resources
if (!i18n.hasResourceBundle("it", "strategy")) {
  i18n.addResourceBundle("it", "translation", { strategy: it }, true, true);
}
if (!i18n.hasResourceBundle("en", "strategy")) {
  i18n.addResourceBundle("en", "translation", { strategy: en }, true, true);
}

const StrategyCard: React.FC = () => {
  const { t } = useTranslation();
  // Using verify finance context for year/month
  const { viewMonth, activeYear, financials } = useFinance();
  const {
    activeStrategy,
    tasks,
    progress,
    getStepAmount,
    executeStep,
    canExecuteStep,
  } = useStrategy();

  if (!activeStrategy) {
    return (
      <div className="h-full bg-white dark:bg-slate-900 rounded-2xl p-4 text-slate-900 dark:text-white shadow-sm dark:shadow-xl border border-slate-100 dark:border-slate-800 relative overflow-hidden transition-all duration-300 flex flex-col">
        <div className="absolute top-0 right-0 w-64 h-64 bg-blue-500/5 dark:bg-blue-500/10 rounded-full blur-3xl -translate-y-1/2 translate-x-1/2 pointer-events-none" />
        <div className="flex-1 flex items-center justify-center relative z-10">
          <div className="flex flex-col items-center text-center">
            <div className="w-12 h-12 rounded-full bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center text-blue-600 dark:text-blue-400 mb-2">
              <ArrowRightLeft size={20} />
            </div>
            <h3 className="text-base font-bold text-slate-800 dark:text-white mb-1">
              {t("strategy.empty_title", "Nessuna Strategia")}
            </h3>
            <p className="text-xs text-slate-500 dark:text-slate-400 mb-2 max-w-[180px] line-clamp-2">
              {t(
                "strategy.empty_desc",
                "Crea la tua prima strategia per organizzare il flusso mensile del tuo reddito."
              )}
            </p>
            <Link
              to="/strategy"
              className="px-3 py-1.5 bg-blue-600 text-white rounded-lg font-bold text-xs hover:bg-blue-500 transition-colors flex items-center gap-1"
            >
              <ArrowRight size={14} />
              {t("strategy.create_first", "Crea Strategia")}
            </Link>
          </div>
        </div>
      </div>
    );
  }

  // Helper to check task completion by ID (using the format expected by MonthlyTasks)
  // tasks from useStrategy contains 'isCompleted', but we might need to check individually for 'canExecuteStep' logic if strict dependency is needed
  // However, useStrategy already does this in 'canExecuteStep'.
  // We can just iterate over 'activeStrategy.steps' and rely on 'tasks' array or use 'financials' directly if needed.
  // The old component iterated activeStrategy.steps.

  // Let's use activeStrategy.steps to preserve the order and data structure,
  // and lookup completion status from the 'tasks' array which is effectively our ViewModel.

  const isStepCompleted = (stepId: string) => {
    // Find corresponding task
    const task = tasks.find((t) => t.id.endsWith(`_${stepId}`)); // crude matching, better to match by exact ID logic if possible
    // Actually, getMonthlyStrategyTasks creates explicit IDs: `${monthIndex}_${step.id}`
    const expectedId = `${viewMonth}_${stepId}`;
    return tasks.find((t) => t.id === expectedId)?.isCompleted || false;
  };

  // Callback for validation (passed to canExecuteStep)
  const checkProgress = (stepId: string) => isStepCompleted(stepId);

  const monthName = new Date(activeYear, viewMonth).toLocaleString(
    i18n.language,
    { month: "long" }
  );
  const capitalizedMonth =
    monthName.charAt(0).toUpperCase() + monthName.slice(1);

  const handleAction = (stepId: string) => {
    executeStep(activeStrategy.id, stepId, checkProgress);
  };

  // Badge Logic
  const getStepBadge = (type: string) => {
    // Note: translations for "strategy.editor.types" might be in global translations or need moving
    // For now assume they exist globally or fallback
    switch (type) {
      case "CHECK":
        return (
          <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400">
            <Eye size={10} /> {t("strategy.editor.types.CHECK", "CHECK")}
          </span>
        );
      case "TRANSFER":
        return (
          <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-amber-100 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400">
            <ArrowRightLeft size={10} />{" "}
            {t("strategy.editor.types.TRANSFER", "TRANSFER")}
          </span>
        );
      default:
        return null;
    }
  };

  return (
    <div className="h-full bg-white dark:bg-slate-900 rounded-2xl p-6 text-slate-900 dark:text-white shadow-sm dark:shadow-xl border border-slate-100 dark:border-slate-800 relative overflow-x-hidden transition-all duration-300 flex flex-col">
      {/* Background Glow */}
      <div className="absolute top-0 right-0 w-64 h-64 bg-blue-500/5 dark:bg-blue-500/10 rounded-full blur-3xl -translate-y-1/2 translate-x-1/2 pointer-events-none" />

      {/* Header */}
      <div className="flex justify-between items-start mb-8 relative z-10">
        <div>
          <h3 className="text-xl font-bold text-slate-900 dark:text-white mb-1">
            {activeStrategy.name}
          </h3>
          <p className="text-slate-500 dark:text-slate-400 text-sm font-medium">
            {t("strategy.checklist_title", "Protocollo Operativo")}{" "}
            {capitalizedMonth} {activeYear}
          </p>
        </div>
        <div className="text-right">
          <span className="text-3xl font-bold text-emerald-600 dark:text-emerald-500">
            {progress}%
          </span>
        </div>
      </div>

      {/* Steps List - Scrollable */}
      <div className="relative space-y-6 z-10 flex-1 overflow-y-auto pr-2">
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
                        {t("strategy.actions.blocked", "Bloccato")}
                      </>
                    ) : (
                      <>
                        <ArrowRight size={14} />
                        {isTransfer
                          ? t("strategy.actions.execute", "Esegui Bonifico")
                          : t("strategy.actions.verify", "Verifica")}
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
