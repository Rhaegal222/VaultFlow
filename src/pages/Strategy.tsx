import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import {
  Settings,
  CheckCircle2,
  Circle,
  ArrowRight,
  Plus,
  Lock,
  Eye,
  ArrowRightLeft,
  AlertCircle,
  ChevronDown,
} from "lucide-react";
import { FeatureHeader } from "@/core/ui";
import { useStrategy } from "../features/strategy/application/useStrategy";
import { useFinance } from "@context/FinanceContext";
import { usePrivacy } from "@context/PrivacyContext";
import { parseValueflowFile } from "../features/strategy/domain/strategyImport";
import StrategyEditor from "../features/strategy/presentation/components/StrategyEditor";
import StrategyAlerts from "../features/strategy/presentation/components/StrategyAlerts";
import { formatCurrency, PRIVACY_MASK } from "../shared/utils";
import { Strategy as StrategyType } from "../types";

const Strategy = () => {
  const { t, i18n } = useTranslation();
  const { configuration } = useFinance();
  const { isPrivacyMode } = usePrivacy();

  // Use Feature Hook Exclusively
  const {
    activeStrategy,
    strategies,
    getStepAmount,
    executeStep,
    undoStep,
    canExecuteStep,
    viewMonth,
    activeYear,
    isStepCompleted,
    saveStrategy,
    setActiveStrategy,
    deleteStrategy,
    activeAlerts,
  } = useStrategy();

  const [isEditorOpen, setIsEditorOpen] = useState(false);
  const [editorStrategy, setEditorStrategy] = useState<StrategyType | null>(
    null
  );
  const [isDragOver, setIsDragOver] = useState(false);

  // Local helper wrapping the hook's selector
  const checkProgress = (stepId: string) => isStepCompleted(stepId);

  // Ideally 'isMonthFinalized' should come from useStrategy/useFinance wrapper
  // For now keeping it false as in original (it was hardcoded false/derived from context which allows readonly)
  // Let's assume useStrategy exposes it or we are ok with current 'false' default for this file if context logic was removed?
  // Original file: const isMonthFinalized = false; Wait, let me check the original file content again.
  // Line 45: const isMonthFinalized = false;
  // Ah, it was hardcoded to false in the previous view.
  // However, StrategyWidget might have had logic?
  // Let's keep it false or TODO: expose from hook.
  const isMonthFinalized = false;

  const handleStrategyChange = (e: React.ChangeEvent<HTMLSelectElement>) => {
    setActiveStrategy(e.target.value);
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
    saveStrategy(updatedStrategy);
  };

  const handleToggleStep = (stepId: string, completed: boolean) => {
    if (isMonthFinalized) return;

    if (completed) {
      undoStep(activeStrategy!.id, stepId);
    } else {
      executeStep(activeStrategy!.id, stepId, checkProgress);
    }
  };

  // Drag-and-drop .valueflow import
  const handleDragOver = (e: React.DragEvent<HTMLDivElement>) => {
    e.preventDefault();
    e.stopPropagation();
    if (e.dataTransfer.types.includes("Files")) {
      setIsDragOver(true);
    }
  };

  const handleDragLeave = (e: React.DragEvent<HTMLDivElement>) => {
    e.preventDefault();
    e.stopPropagation();
    setIsDragOver(false);
  };

  const handleDrop = async (e: React.DragEvent<HTMLDivElement>) => {
    e.preventDefault();
    e.stopPropagation();
    setIsDragOver(false);

    const files = Array.from(e.dataTransfer.files);
    const strategyFile = files.find(
      (f) => f.name.endsWith(".valueflow") || f.name.endsWith(".json")
    );

    if (!strategyFile) {
      console.warn("No .valueflow or .json file found in drop");
      return;
    }

    try {
      const content = await strategyFile.text();
      const strategy = parseValueflowFile(content);

      if (strategy) {
        // Open editor with imported strategy
        setEditorStrategy(strategy);
        setIsEditorOpen(true);
      } else {
        alert(t("strategy.import_error", "File .valueflow non valido"));
      }
    } catch (error) {
      console.error("Error reading .valueflow file:", error);
      alert(t("strategy.import_error", "Errore durante l'importazione"));
    }
  };

  const currentStrategies = strategies || [];

  // Calculate progress (Logic moved to hook, but for UI feedback we re-calculate or reuse hook's 'progress'?)
  // Hook provides 'progress' (percentage).
  // Original page calculated it manually.
  // Let's use the manual calc here for 'completedCount' display if needed, or rely on hook.
  // Original code computed 'progressPercent' locally.
  const completedCount = activeStrategy
    ? activeStrategy.steps.filter((s) => isStepCompleted(s.id)).length
    : 0;
  const totalCount = activeStrategy ? activeStrategy.steps.length : 0;
  const progressPercent =
    totalCount > 0 ? Math.round((completedCount / totalCount) * 100) : 0;

  // Month name
  const monthName = new Date(activeYear, viewMonth).toLocaleString(
    i18n.language,
    { month: "long" }
  );
  const capitalizedMonth =
    monthName.charAt(0).toUpperCase() + monthName.slice(1);

  // Step type badge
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
    <div
      className="space-y-6 animate-in fade-in duration-500 pb-20 relative"
      onDragOver={handleDragOver}
      onDragLeave={handleDragLeave}
      onDrop={handleDrop}
    >
      {/* Drag-and-drop overlay */}
      {isDragOver && (
        <div className="fixed inset-0 z-50 bg-blue-500/20 backdrop-blur-sm flex items-center justify-center pointer-events-none">
          <div className="bg-white dark:bg-slate-800 rounded-2xl p-8 shadow-2xl border-4 border-dashed border-blue-500 text-center">
            <div className="text-4xl mb-4">📥</div>
            <p className="text-xl font-bold text-slate-800 dark:text-white">
              {t("strategy.drop_here", "Rilascia qui il file .valueflow")}
            </p>
            <p className="text-sm text-slate-500 dark:text-slate-400 mt-2">
              {t("strategy.drop_hint", "Per importare una strategia")}
            </p>
          </div>
        </div>
      )}

      {/* Read-Only Banner */}
      {isMonthFinalized && (
        <div className="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-xl p-4 flex items-center gap-3">
          <Lock className="text-amber-600 dark:text-amber-400" size={20} />
          <div>
            <p className="font-bold text-amber-800 dark:text-amber-300">
              {t("strategy.month_finalized_title") || "Mese Finalizzato"}
            </p>
            <p className="text-sm text-amber-600 dark:text-amber-400">
              {t("strategy.month_finalized_desc") ||
                "Questo mese è in sola lettura. Non puoi modificare gli step."}
            </p>
          </div>
        </div>
      )}

      {/* Header */}
      <FeatureHeader
        icon={<CheckCircle2 size={24} />}
        title={
          activeStrategy ? activeStrategy.name : t("strategy.editor.title_new")
        }
        subtitle={
          <>
            {t("strategy.checklist_title")} {capitalizedMonth} {activeYear} —{" "}
            <span className="font-bold text-emerald-600 dark:text-emerald-400">
              {progressPercent}%
            </span>{" "}
            {t("common.complete") || "completato"}
          </>
        }
        color="blue"
        actions={
          <>
            {/* Strategy Selector - only show if there are strategies */}
            {currentStrategies.length > 0 && (
              <div className="relative">
                <select
                  value={activeStrategy?.id || ""}
                  onChange={handleStrategyChange}
                  disabled={isMonthFinalized}
                  className="appearance-none bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 text-sm font-bold rounded-lg py-2 pl-4 pr-10 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/30 hover:bg-slate-50 dark:hover:bg-slate-700 transition-all cursor-pointer disabled:opacity-50"
                >
                  {currentStrategies.map((s) => (
                    <option key={s.id} value={s.id}>
                      {s.name}
                    </option>
                  ))}
                </select>
                <ChevronDown
                  className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-500 pointer-events-none"
                  size={16}
                />
              </div>
            )}

            {/* Options/Edit button - secondary variant */}
            <button
              onClick={handleOpenEdit}
              disabled={!activeStrategy || isMonthFinalized}
              className="border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 px-4 py-2 rounded-lg font-bold text-sm flex items-center gap-2 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <Settings size={16} /> {t("common.options", "Opzioni")}
            </button>

            {/* Create button - far right */}
            <button
              onClick={handleOpenCreate}
              disabled={isMonthFinalized}
              className="bg-blue-600 text-white px-4 py-2 rounded-lg font-bold text-sm flex items-center gap-2 hover:bg-blue-500 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <Plus size={16} /> {t("strategy.actions.create_new")}
            </button>
          </>
        }
      />

      {/* Active Alerts */}
      {activeAlerts && activeAlerts.length > 0 && (
        <StrategyAlerts alerts={activeAlerts} />
      )}

      {/* Empty State */}
      {!activeStrategy && currentStrategies.length === 0 && (
        <div className="bg-white dark:bg-slate-900 rounded-2xl p-12 text-center border border-slate-200 dark:border-slate-800">
          <div className="w-20 h-20 rounded-full bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center text-blue-600 dark:text-blue-400 mx-auto mb-6">
            <Plus size={36} />
          </div>
          <h3 className="text-xl font-bold text-slate-800 dark:text-white mb-2">
            {t("strategy.empty_title", "Nessuna Strategia")}
          </h3>
          <p className="text-slate-500 dark:text-slate-400 mb-6 max-w-md mx-auto">
            {t(
              "strategy.empty_desc",
              "Crea la tua prima strategia per organizzare il flusso mensile del tuo reddito. Definisci i passaggi per allocare entrate, fondi e spese."
            )}
          </p>
          <button
            onClick={handleOpenCreate}
            className="px-6 py-3 bg-blue-600 text-white rounded-xl font-bold text-sm hover:bg-blue-500 transition-colors inline-flex items-center gap-2"
          >
            <Plus size={18} />
            {t("strategy.create_first", "Crea la tua Prima Strategia")}
          </button>
        </div>
      )}

      {/* Steps List */}
      {activeStrategy && (
        <div className="grid gap-4">
          {activeStrategy.steps.map((step, index) => {
            const amount = getStepAmount(step);
            const completed = isStepCompleted(step.id);
            const canExecute = canExecuteStep(step.order, checkProgress);
            const isBlocked = !completed && !canExecute;
            const isTransfer = step.type === "TRANSFER";

            return (
              <div
                key={step.id}
                className={`p-5 rounded-xl border flex items-center gap-5 transition-all ${
                  completed
                    ? "bg-emerald-50/50 dark:bg-emerald-900/10 border-emerald-200 dark:border-emerald-800"
                    : isBlocked
                    ? "bg-slate-50 dark:bg-slate-900/50 border-slate-200 dark:border-slate-800 opacity-60"
                    : "bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800"
                }`}
              >
                {/* Status Icon */}
                <button
                  onClick={() => handleToggleStep(step.id, completed)}
                  disabled={isMonthFinalized || isBlocked}
                  className="shrink-0 disabled:cursor-not-allowed"
                >
                  {completed ? (
                    <div className="w-12 h-12 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 flex items-center justify-center">
                      <CheckCircle2 size={24} />
                    </div>
                  ) : isBlocked ? (
                    <div className="w-12 h-12 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center">
                      <Lock size={20} />
                    </div>
                  ) : (
                    <div className="w-12 h-12 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors">
                      <Circle size={24} />
                    </div>
                  )}
                </button>

                <div className="flex-1">
                  <div className="flex items-center gap-2 mb-1">
                    <h4
                      className={`font-bold text-lg ${
                        completed
                          ? "text-emerald-900 dark:text-emerald-400 line-through"
                          : isBlocked
                          ? "text-slate-400 dark:text-slate-500"
                          : "text-slate-800 dark:text-white"
                      }`}
                    >
                      {step.label}
                    </h4>
                    {getStepBadge(step.type)}
                  </div>
                  <p
                    className={`text-sm ${
                      completed || isBlocked
                        ? "text-slate-400 dark:text-slate-500"
                        : "text-slate-500 dark:text-slate-400"
                    }`}
                  >
                    {step.description}
                  </p>

                  {/* Chip for Amount Source */}
                  <div className="mt-2 inline-flex items-center gap-2 px-2 py-1 bg-slate-100 dark:bg-slate-800 rounded text-xs font-mono text-slate-500">
                    <span className="uppercase">
                      {t(`strategy.editor.sources.${step.flow.amountSource}`) ||
                        step.flow.amountSource}
                    </span>
                    {step.flow.toAccountId && (
                      <>
                        <ArrowRight size={10} />
                        <span>
                          {configuration.assets.find(
                            (a) => a.id === step.flow.toAccountId
                          )?.name || step.flow.toAccountId}
                        </span>
                      </>
                    )}
                  </div>
                </div>

                <div className="text-right">
                  <div
                    className={`text-2xl font-mono font-bold ${
                      completed
                        ? "text-emerald-600 dark:text-emerald-400"
                        : isBlocked
                        ? "text-slate-300 dark:text-slate-600"
                        : "text-slate-800 dark:text-white"
                    }`}
                  >
                    {formatCurrency(
                      amount,
                      i18n.language,
                      "EUR",
                      isPrivacyMode
                    )}
                  </div>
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
        onDelete={deleteStrategy}
      />
    </div>
  );
};

export default Strategy;
