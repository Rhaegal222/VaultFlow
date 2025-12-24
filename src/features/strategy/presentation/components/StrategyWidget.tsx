import React from "react";
import { useStrategy } from "../../application/useStrategy";
import { useTranslation } from "react-i18next";
import {
  CheckCircle2,
  Circle,
  ArrowRight,
  ListTodo,
  ClipboardCheck,
} from "lucide-react";
import { formatCurrency } from "../../../../shared/utils";

// Import local translations for this feature
import { it } from "../../locales/it";
import { en } from "../../locales/en";

// Register feature translations (temporary solution until we have a better loader)
// In a real app, this might be handled by a dynamic loader or context
import i18n from "../../../../core/i18n";

// Extend i18n resources for this feature dynamically
// Note: This is a side-effect, usually done in a specific init file
if (!i18n.hasResourceBundle("it", "strategy")) {
  i18n.addResourceBundle("it", "translation", { strategy: it }, true, true);
}
if (!i18n.hasResourceBundle("en", "strategy")) {
  i18n.addResourceBundle("en", "translation", { strategy: en }, true, true);
}

const StrategyWidget = () => {
  const { tasks, progress, toggleTask } = useStrategy();
  const { t } = useTranslation();

  // Determine State
  const isEmptyState = tasks.length === 0;

  if (isEmptyState) {
    return (
      <div className="bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm text-center">
        <div className="p-3 bg-slate-200 dark:bg-slate-800 rounded-full inline-block mb-3">
          <ClipboardCheck className="text-slate-400" size={24} />
        </div>
        <p className="text-slate-500 font-medium">
          {t("strategy.incomplete_config")}
        </p>
        <p className="text-xs text-slate-400 mt-1">
          {t("strategy.configure_to_generate")}
        </p>
      </div>
    );
  }

  return (
    <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden shadow-sm flex flex-col md:flex-row">
      {/* Sidebar / Info */}
      <div className="bg-slate-50 dark:bg-slate-950/50 p-6 md:w-1/3 border-b md:border-b-0 md:border-r border-slate-200 dark:border-slate-800 flex flex-col justify-center">
        <div className="flex items-center gap-2 mb-2">
          <div className="p-2 bg-emerald-100 dark:bg-emerald-900/30 rounded-lg text-emerald-600 dark:text-emerald-400">
            <ListTodo size={20} />
          </div>
          <h2 className="text-lg font-bold text-slate-800 dark:text-white">
            {t("strategy.title")}
          </h2>
        </div>
        <p className="text-sm text-slate-500 dark:text-slate-400 mb-6 leading-relaxed">
          {t("strategy.checklist_desc")}
        </p>

        {/* Progress Indicator */}
        <div>
          <div className="flex justify-between text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">
            <span>{t("strategy.progress_status")}</span>
            <span>{Math.round(progress)}%</span>
          </div>
          <div className="h-2 w-full bg-slate-200 dark:bg-slate-800 rounded-full overflow-hidden">
            <div
              className="h-full bg-emerald-500 transition-all duration-700 ease-out"
              style={{ width: `${progress}%` }}
            ></div>
          </div>
        </div>
      </div>

      {/* Task List */}
      <div className="p-6 md:w-2/3 flex-1 overflow-y-auto max-h-[400px] custom-scrollbar">
        <div className="space-y-3">
          {tasks.map((task) => (
            <div
              key={task.id}
              onClick={() => toggleTask(task.id)}
              className={`
                        group flex items-start gap-4 p-4 rounded-xl border cursor-pointer transition-all duration-200
                        ${
                          task.isCompleted
                            ? "bg-slate-50 dark:bg-slate-900/50 border-slate-200 dark:border-slate-800 opacity-60"
                            : "bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-700 hover:border-emerald-500/50 hover:shadow-md"
                        }
                    `}
            >
              {/* Checkbox Atom */}
              <div
                className={`mt-0.5 shrink-0 transition-colors ${
                  task.isCompleted
                    ? "text-emerald-500"
                    : "text-slate-300 group-hover:text-emerald-400"
                }`}
              >
                {task.isCompleted ? (
                  <CheckCircle2
                    size={24}
                    className="fill-emerald-100 dark:fill-emerald-900/20"
                  />
                ) : (
                  <Circle size={24} />
                )}
              </div>

              <div className="flex-1">
                <div className="flex justify-between items-start">
                  <h4
                    className={`font-bold text-sm ${
                      task.isCompleted
                        ? "text-slate-500 line-through"
                        : "text-slate-800 dark:text-slate-200"
                    }`}
                  >
                    {task.label}
                  </h4>
                  {task.targetAmount !== undefined && (
                    <span
                      className={`text-xs font-mono font-bold px-2 py-0.5 rounded ${
                        task.isCompleted
                          ? "bg-slate-100 dark:bg-slate-800 text-slate-400"
                          : "bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400"
                      }`}
                    >
                      {formatCurrency(task.targetAmount)}
                    </span>
                  )}
                </div>
                {task.actionType === "TRANSFER" && !task.isCompleted && (
                  <div className="mt-2 flex items-center gap-1 text-[10px] font-bold text-orange-500 uppercase tracking-wide">
                    <ArrowRight size={12} /> {t("strategy.requires_transfer")}
                  </div>
                )}
              </div>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
};

export default StrategyWidget;
