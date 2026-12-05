"use client";

import React from "react";
import { useFinance } from "../../../context/FinanceContext";
import { useStrategy } from "../../../features/strategy/application/useStrategy";
import { ArrowRight } from "lucide-react";
import { Card } from "../../../core/ui";
import { useTranslation } from "react-i18next";

const StrategyChecklist = () => {
  const { configuration, viewMonth } = useFinance();
  const {
    activeStrategy,
    getStepAmount,
    isStepCompleted,
    executeStep,
    undoStep,
  } = useStrategy();
  const { t, i18n } = useTranslation();

  const strategySteps = activeStrategy?.steps || [];

  // Calculate Progress
  const completedCount = strategySteps.filter((s) =>
    isStepCompleted(s.id)
  ).length;
  const progress =
    strategySteps.length > 0
      ? (completedCount / strategySteps.length) * 100
      : 0;

  // Safe month name access
  const monthNames = [
    "Gennaio",
    "Febbraio",
    "Marzo",
    "Aprile",
    "Maggio",
    "Giugno",
    "Luglio",
    "Agosto",
    "Settembre",
    "Ottobre",
    "Novembre",
    "Dicembre",
  ];
  const localizedMonthName =
    (t("common.month_names", { returnObjects: true }) as string[])?.[
      viewMonth
    ] || monthNames[viewMonth];

  // Handle toggle using the proper executeStep/undoStep
  const handleToggle = (stepId: string) => {
    const completed = isStepCompleted(stepId);
    if (completed) {
      undoStep(activeStrategy?.id || "", stepId);
    } else {
      executeStep(activeStrategy?.id || "", stepId);
    }
  };

  return (
    <Card className="flex flex-col h-full">
      <div className="flex justify-between items-center mb-6">
        <div>
          <h3 className="font-bold text-lg text-slate-800 dark:text-white">
            {activeStrategy?.name || t("dashboard.strategy_title")}
          </h3>
          <p className="text-sm text-slate-500">
            Protocollo Operativo {localizedMonthName}{" "}
            {configuration.currentYear}
          </p>
        </div>
        <div className="text-right">
          <span className="text-2xl font-bold text-emerald-500">
            {Math.round(progress)}%
          </span>
        </div>
      </div>

      <div className="space-y-4 flex-1">
        {strategySteps.map((step) => {
          const completed = isStepCompleted(step.id);
          return (
            <div
              key={step.id}
              onClick={() => handleToggle(step.id)}
              className={`relative pl-8 border-l-2 transition-all cursor-pointer group ${
                completed
                  ? "border-emerald-500 opacity-60"
                  : "border-slate-200 dark:border-slate-800 hover:border-emerald-500/50"
              }`}
            >
              <div
                className={`absolute -left-[9px] top-0 w-4 h-4 rounded-full border-2 transition-colors ${
                  completed
                    ? "bg-emerald-500 border-emerald-500"
                    : "bg-slate-50 dark:bg-slate-900 border-slate-300 dark:border-slate-600 group-hover:border-emerald-400"
                }`}
              ></div>

              <div className="flex justify-between items-start">
                <div>
                  <h4
                    className={`font-bold text-sm ${
                      completed
                        ? "text-slate-500 line-through"
                        : "text-slate-800 dark:text-slate-200"
                    }`}
                  >
                    {step.label}
                  </h4>
                  <p className="text-xs text-slate-500 mt-0.5">
                    {step.description}
                  </p>
                  {!completed && step.type === "TRANSFER" && (
                    <span className="inline-flex items-center gap-1 text-[10px] font-bold text-orange-500 mt-1 uppercase tracking-wide">
                      <ArrowRight size={10} /> {t("strategy.requires_transfer")}
                    </span>
                  )}
                </div>
                <div className="text-right">
                  <span className="font-mono text-sm font-bold text-slate-700 dark:text-slate-300">
                    {new Intl.NumberFormat("it-IT", {
                      style: "currency",
                      currency: "EUR",
                    }).format(getStepAmount(step))}
                  </span>
                </div>
              </div>
            </div>
          );
        })}
      </div>
    </Card>
  );
};

export default StrategyChecklist;
