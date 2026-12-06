"use client";

import React from "react";
import { CheckCircle2 } from "lucide-react";

interface BreadcrumbStep {
  num: number;
  label: string;
}

interface StepperProps {
  steps: BreadcrumbStep[];
  currentStep: number;
  onStepClick?: (step: number) => void;
}

const Stepper: React.FC<StepperProps> = ({
  steps,
  currentStep,
  onStepClick,
}) => {
  return (
    <div className="flex flex-wrap gap-2">
      {steps.map((step) => {
        const isActive = step.num === currentStep;
        const isDone = step.num < currentStep;

        const baseClasses =
          "flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-bold transition-all";

        const stateClasses = isActive
          ? "bg-emerald-600 text-white shadow-md shadow-emerald-500/20"
          : isDone
          ? "bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400"
          : "bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400";

        const cursorClass = onStepClick
          ? "cursor-pointer hover:opacity-80"
          : "";

        return (
          <div
            key={step.num}
            onClick={() => onStepClick?.(step.num)}
            className={`${baseClasses} ${stateClasses} ${cursorClass}`}
          >
            <span
              className={`w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold ${
                isActive
                  ? "bg-white/20 text-white"
                  : isDone
                  ? "bg-emerald-200 dark:bg-emerald-800 text-emerald-700 dark:text-emerald-300"
                  : "bg-slate-200 dark:bg-slate-700 text-slate-500 dark:text-slate-400"
              }`}
            >
              {isDone ? <CheckCircle2 size={12} /> : step.num}
            </span>
            <span className="whitespace-nowrap">{step.label}</span>
          </div>
        );
      })}
    </div>
  );
};

export default Stepper;
