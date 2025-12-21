import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import { Settings, CheckCircle2, Circle, ArrowRight, Plus } from "lucide-react";
import { useStrategy } from "../hooks/useStrategy";
import StrategyEditor from "../components/modals/StrategyEditor";
import { useFinance } from "../context/FinanceContext";
import { formatCurrency } from "../services/financeService";
import { Strategy as StrategyType } from "../types";

const Strategy = () => {
  const { t, i18n } = useTranslation();
  const { activeStrategy, strategies, getStepAmount, executeStep, undoStep } =
    useStrategy();
  const { updateConfiguration, configuration } = useFinance();
  const [isEditorOpen, setIsEditorOpen] = useState(false);
  const [editorStrategy, setEditorStrategy] = useState<StrategyType | null>(
    null
  );

  const handleStrategyChange = (e: React.ChangeEvent<HTMLSelectElement>) => {
    updateConfiguration({ activeStrategyId: e.target.value });
  };

  const handleOpenCreate = () => {
    setEditorStrategy(null);
    setIsEditorOpen(true);
  };

  const handleOpenEdit = () => {
    setEditorStrategy(activeStrategy);
    setIsEditorOpen(true);
  };

  const handleSaveStrategy = (updatedStrategy: any) => {
    const newStrategies = configuration.strategies.map((s) =>
      s.id === updatedStrategy.id ? updatedStrategy : s
    );
    if (!configuration.strategies.find((s) => s.id === updatedStrategy.id)) {
      newStrategies.push(updatedStrategy);
    }
    updateConfiguration({
      strategies: newStrategies,
      activeStrategyId: updatedStrategy.id,
    });
  };

  const currentStrategies = strategies || [];

  return (
    <div className="space-y-6 animate-in fade-in duration-500 pb-20">
      <div className="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
          <h2 className="text-xl font-bold text-slate-800 dark:text-white">
            {activeStrategy
              ? activeStrategy.name
              : t("strategy.editor.title_new")}
          </h2>
          <p className="text-slate-500 dark:text-slate-400 text-sm">
            {activeStrategy
              ? activeStrategy.description
              : t("strategy.checklist_desc")}
          </p>
        </div>

        <div className="flex gap-3 w-full md:w-auto">
          {/* Strategy Selector */}
          <select
            value={activeStrategy?.id || ""}
            onChange={handleStrategyChange}
            className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-sm rounded-lg p-2.5 outline-none focus:border-blue-500"
          >
            {currentStrategies.map((s) => (
              <option key={s.id} value={s.id}>
                {s.name}
              </option>
            ))}
          </select>

          <button
            onClick={handleOpenCreate}
            className="bg-blue-600 text-white px-4 py-2 rounded-lg font-bold text-sm flex items-center gap-2 hover:bg-blue-500 transition-colors"
          >
            <Plus size={16} /> {t("strategy.actions.create_new")}
          </button>

          <button
            onClick={handleOpenEdit}
            disabled={!activeStrategy}
            className="bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 px-4 py-2 rounded-lg font-bold text-sm flex items-center gap-2 hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
          >
            <Settings size={16} /> {t("common.edit")}
          </button>
        </div>
      </div>

      {/* Steps List */}
      {activeStrategy && (
        <div className="grid gap-4">
          {activeStrategy.steps.map((step) => {
            const amount = getStepAmount(step);
            return (
              <div
                key={step.id}
                className={`p-5 rounded-xl border flex items-center gap-5 transition-all ${
                  step.isCompleted
                    ? "bg-emerald-50/50 dark:bg-emerald-900/10 border-emerald-200 dark:border-emerald-800"
                    : "bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800"
                }`}
              >
                {/* Status Icon */}
                <button
                  onClick={() =>
                    step.isCompleted
                      ? undoStep(activeStrategy.id, step.id)
                      : executeStep(activeStrategy.id, step.id)
                  }
                  className="shrink-0"
                >
                  {step.isCompleted ? (
                    <div className="w-12 h-12 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 flex items-center justify-center">
                      <CheckCircle2 size={24} />
                    </div>
                  ) : (
                    <div className="w-12 h-12 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center group-hover:bg-slate-200 dark:group-hover:bg-slate-700">
                      <Circle size={24} />
                    </div>
                  )}
                </button>

                <div className="flex-1">
                  <h4
                    className={`font-bold text-lg ${
                      step.isCompleted
                        ? "text-emerald-900 dark:text-emerald-400"
                        : "text-slate-800 dark:text-white"
                    }`}
                  >
                    {step.label}
                  </h4>
                  <p className="text-slate-500">{step.description}</p>

                  {/* Chip for Amount Source */}
                  <div className="mt-2 inline-flex items-center gap-2 px-2 py-1 bg-slate-100 dark:bg-slate-800 rounded text-xs font-mono text-slate-500">
                    <span className="uppercase">
                      {t(`strategy.editor.sources.${step.flow.amountSource}`) ||
                        step.flow.amountSource}
                    </span>
                    {step.flow.toAccountId && (
                      <>
                        <ArrowRight size={10} />
                        <span>{step.flow.toAccountId}</span>
                      </>
                    )}
                  </div>
                </div>

                <div className="text-right">
                  <div
                    className={`text-2xl font-mono font-bold ${
                      step.isCompleted
                        ? "text-emerald-600 dark:text-emerald-400"
                        : "text-slate-800 dark:text-white"
                    }`}
                  >
                    {formatCurrency(amount, i18n.language)}
                  </div>
                  {!step.isCompleted && (
                    <button
                      onClick={() => executeStep(activeStrategy.id, step.id)}
                      className="mt-2 text-xs font-bold text-blue-500 hover:text-blue-400 uppercase tracking-wider"
                    >
                      {step.type === "TRANSFER"
                        ? t("strategy.actions.execute")
                        : t("strategy.actions.verify")}
                    </button>
                  )}
                </div>
              </div>
            );
          })}
        </div>
      )}

      <StrategyEditor
        isOpen={isEditorOpen}
        onClose={() => setIsEditorOpen(false)}
        initialStrategy={editorStrategy}
        onSave={handleSaveStrategy}
      />
    </div>
  );
};

export default Strategy;
