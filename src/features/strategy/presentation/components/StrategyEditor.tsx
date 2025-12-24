import React, { useState, useEffect } from "react";
import { useTranslation } from "react-i18next";
import Button from "@/core/ui/Button";
import ModalFooter from "@/core/ui/ModalFooter";
import { X, Plus, Trash2, ArrowRight, Save } from "lucide-react";
import {
  Strategy,
  StrategyStep,
  StepType,
  AmountSource,
} from "../../domain/types";
import { useFinance } from "@context/FinanceContext";

interface StrategyEditorProps {
  isOpen: boolean;
  onClose: () => void;
  initialStrategy: Strategy | null;
  onSave: (strategy: Strategy) => void;
  onDelete?: (strategyId: string) => void;
}

const StrategyEditor: React.FC<StrategyEditorProps> = ({
  isOpen,
  onClose,
  initialStrategy,
  onSave,
  onDelete,
}) => {
  const { t } = useTranslation();
  const { configuration } = useFinance();
  const [name, setName] = useState("");
  const [steps, setSteps] = useState<StrategyStep[]>([]);

  useEffect(() => {
    if (initialStrategy) {
      setName(initialStrategy.name);
      setSteps(initialStrategy.steps);
    } else {
      setName("");
      setSteps([]);
    }
  }, [initialStrategy, isOpen]);

  if (!isOpen) return null;

  const handleAddStep = () => {
    const newStep: StrategyStep = {
      id: crypto.randomUUID(),
      order: steps.length + 1,
      label: "New Step",
      description: "",
      type: "CHECK",
      flow: { amountSource: "TOTAL_INCOME" },
      isCompleted: false,
    };
    setSteps([...steps, newStep]);
  };

  const updateStep = (id: string, updates: Partial<StrategyStep>) => {
    setSteps(steps.map((s) => (s.id === id ? { ...s, ...updates } : s)));
  };

  const updateFlow = (id: string, updates: Partial<StrategyStep["flow"]>) => {
    setSteps(
      steps.map((s) =>
        s.id === id ? { ...s, flow: { ...s.flow, ...updates } } : s
      )
    );
  };

  const handleDeleteStep = (id: string) => {
    setSteps(steps.filter((s) => s.id !== id));
  };

  const handleSave = () => {
    if (!name) return;
    const strategy: Strategy = {
      id: initialStrategy?.id || crypto.randomUUID(),
      name,
      description: initialStrategy?.description || "",
      steps: steps.map((s, idx) => ({ ...s, order: idx + 1 })),
    };
    onSave(strategy);
    onClose();
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
      <div className="bg-white dark:bg-slate-900 w-full max-w-4xl h-[90vh] rounded-2xl flex flex-col overflow-hidden shadow-2xl border border-slate-800">
        {/* Header */}
        <div className="p-5 border-b border-slate-800 flex justify-between items-center bg-slate-950">
          <h2 className="text-xl font-bold text-white">
            {initialStrategy
              ? t("strategy.editor.title_edit")
              : t("strategy.editor.title_new")}
          </h2>
          <Button
            onClick={onClose}
            variant="ghost"
            icon={<X size={24} />}
            className="text-slate-400 hover:text-white w-auto h-auto p-2 rounded-full hover:bg-slate-800"
          />
        </div>

        {/* Body */}
        <div className="flex-1 overflow-y-auto p-6 space-y-6 bg-slate-900/50">
          <div>
            <label className="block text-xs uppercase font-bold text-slate-500 mb-2">
              {t("strategy.editor.name_label")}
            </label>
            <input
              type="text"
              value={name}
              onChange={(e) => setName(e.target.value)}
              className="w-full bg-slate-800 border border-slate-700 rounded-lg p-3 text-white focus:border-blue-500 outline-none"
              placeholder="e.g. Bancomat Inverso"
            />
          </div>

          <div className="space-y-4">
            <div className="flex justify-between items-center">
              <label className="text-xs uppercase font-bold text-slate-500">
                {t("strategy.editor.steps_label")}
              </label>
              <Button
                onClick={handleAddStep}
                variant="ghost"
                size="sm"
                icon={<Plus size={16} />}
                className="text-blue-400 hover:text-blue-300"
              >
                {t("strategy.editor.add_step")}
              </Button>
            </div>

            {steps.map((step, index) => (
              <div
                key={step.id}
                draggable
                onDragStart={(e) => {
                  e.dataTransfer.setData("text/plain", index.toString());
                  e.dataTransfer.effectAllowed = "move";
                }}
                onDragOver={(e) => {
                  e.preventDefault();
                  e.dataTransfer.dropEffect = "move";
                }}
                onDrop={(e) => {
                  e.preventDefault();
                  const draggedIdx = Number(
                    e.dataTransfer.getData("text/plain")
                  );
                  if (draggedIdx === index) return;

                  const newSteps = [...steps];
                  const [draggedStep] = newSteps.splice(draggedIdx, 1);
                  newSteps.splice(index, 0, draggedStep);
                  setSteps(newSteps);
                }}
                className="bg-slate-800 p-4 rounded-xl border border-slate-700 space-y-4 transition-all hover:border-slate-600 cursor-move"
              >
                <div className="flex justify-between items-center border-b border-slate-700/50 pb-2 mb-2">
                  <div className="flex items-center gap-2 text-slate-500">
                    <div className="p-1 rounded hover:bg-slate-700 cursor-grab active:cursor-grabbing">
                      <svg
                        width="16"
                        height="16"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                      >
                        <circle cx="9" cy="12" r="1" />
                        <circle cx="9" cy="5" r="1" />
                        <circle cx="9" cy="19" r="1" />
                        <circle cx="15" cy="12" r="1" />
                        <circle cx="15" cy="5" r="1" />
                        <circle cx="15" cy="19" r="1" />
                      </svg>
                    </div>
                    <span className="text-xs font-bold uppercase tracking-wider">
                      Passaggio {index + 1}
                    </span>
                  </div>
                  <Button
                    onClick={() => handleDeleteStep(step.id)}
                    variant="ghost"
                    size="sm"
                    icon={<Trash2 size={16} />}
                    className="text-slate-500 hover:text-rose-500 hover:bg-slate-700 p-1 h-auto w-auto"
                  />
                </div>

                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <input
                    type="text"
                    value={step.label}
                    onChange={(e) =>
                      updateStep(step.id, { label: e.target.value })
                    }
                    className="bg-slate-900 border border-slate-700 rounded px-3 py-2 text-white font-bold"
                    placeholder="Step Label"
                  />
                  <select
                    value={step.type}
                    onChange={(e) =>
                      updateStep(step.id, { type: e.target.value as StepType })
                    }
                    className="bg-slate-900 border border-slate-700 rounded px-3 py-2 text-white"
                  >
                    <option value="CHECK">
                      {t("strategy.editor.types.CHECK")}
                    </option>
                    <option value="TRANSFER">
                      {t("strategy.editor.types.TRANSFER")}
                    </option>
                    <option value="INCOME">
                      {t("strategy.editor.types.INCOME")}
                    </option>
                    <option value="EXPENSE">
                      {t("strategy.editor.types.EXPENSE")}
                    </option>
                  </select>
                </div>
                <input
                  type="text"
                  value={step.description}
                  onChange={(e) =>
                    updateStep(step.id, { description: e.target.value })
                  }
                  className="w-full bg-slate-900 border border-slate-700 rounded px-3 py-2 text-slate-400 text-sm"
                  placeholder={t("strategy.editor.step_desc")}
                />

                {/* Flow Config */}
                {(step.type === "TRANSFER" || step.type === "CHECK") && (
                  <div className="bg-slate-900/50 p-3 rounded-lg flex items-center gap-3 text-sm">
                    <span className="text-slate-500">
                      {t("fundModal.amount")}:
                    </span>
                    <select
                      value={step.flow.amountSource}
                      onChange={(e) =>
                        updateFlow(step.id, {
                          amountSource: e.target.value as AmountSource,
                        })
                      }
                      className="bg-slate-800 border border-slate-700 rounded px-2 py-1 text-white text-xs"
                    >
                      <option value="TOTAL_INCOME">
                        {t("strategy.editor.sources.TOTAL_INCOME")}
                      </option>
                      <option value="SINKING_FUNDS">
                        {t("strategy.editor.sources.SINKING_FUNDS")}
                      </option>
                      <option value="LIFESTYLE">
                        {t("strategy.editor.sources.LIFESTYLE")}
                      </option>
                      <option value="SURPLUS">
                        {t("strategy.editor.sources.SURPLUS")}
                      </option>
                      <option value="CUSTOM">
                        {t("strategy.editor.sources.CUSTOM")}
                      </option>
                    </select>

                    {step.type === "TRANSFER" && (
                      <>
                        <ArrowRight size={14} className="text-slate-500" />
                        <span className="text-slate-500">
                          {t("strategy.editor.to_label")}:
                        </span>
                        <select
                          value={step.flow.toAccountId || ""}
                          onChange={(e) =>
                            updateFlow(step.id, { toAccountId: e.target.value })
                          }
                          className="bg-slate-800 border border-slate-700 rounded px-2 py-1 text-white text-xs flex-1 max-w-[200px]"
                        >
                          <option value="">-- Select Asset --</option>
                          {configuration.assets.map((asset) => (
                            <option key={asset.id} value={asset.id}>
                              {asset.name}
                            </option>
                          ))}
                        </select>
                      </>
                    )}
                  </div>
                )}
              </div>
            ))}
          </div>
        </div>

        {/* Footer */}
        <ModalFooter
          onCancel={onClose}
          onSave={handleSave}
          onDelete={
            initialStrategy && onDelete
              ? () => {
                  if (
                    window.confirm(
                      t(
                        "strategy.editor.confirm_delete",
                        "Sei sicuro di voler eliminare questa strategia?"
                      )
                    )
                  ) {
                    onDelete(initialStrategy.id);
                    onClose();
                  }
                }
              : undefined
          }
          isEditing={!!initialStrategy}
          saveLabel={t("strategy.editor.save")}
          cancelLabel={t("strategy.editor.cancel")}
          themeColor="emerald"
        />
      </div>
    </div>
  );
};

export default StrategyEditor;
