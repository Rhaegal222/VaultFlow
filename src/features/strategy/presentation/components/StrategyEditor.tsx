import React, { useState, useEffect } from "react";
import { useTranslation } from "react-i18next";
import { X, Plus, Trash2, ArrowRight } from "lucide-react";
import {
  Button,
  Input,
  Select,
  SelectGrouped,
  InputCurrency,
  Toggle,
  ModalFooter,
} from "@/core/ui";
import { Strategy, StrategyStep, StepType } from "../../domain/types";
import { useFinance } from "@context/FinanceContext";

interface StrategyEditorProps {
  isOpen: boolean;
  onClose: () => void;
  initialStrategy: Strategy | null;
  onSave: (strategy: Strategy) => void;
  onDelete?: (strategyId: string) => void;
}

// Step type options
const STEP_TYPE_OPTIONS = [
  { value: "INCOME", label: "Versamento" },
  { value: "TRANSFER", label: "Trasferimento" },
  { value: "EXPENSE", label: "Spesa" },
  { value: "CHECK", label: "Verifica" },
];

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

  // Build asset options for Select
  const assetOptions = configuration.assets.map((asset) => ({
    value: asset.id,
    label: asset.name,
  }));

  // Build grouped options for SelectGrouped (assets + funds)
  const destinationGroups = [
    {
      label: t("common.assets", "Asset"),
      options: configuration.assets.map((asset) => ({
        value: `asset:${asset.id}`,
        label: asset.name,
      })),
    },
  ];

  const handleAddStep = () => {
    const newStep: StrategyStep = {
      id: crypto.randomUUID(),
      order: steps.length + 1,
      label: t("strategy.editor.new_step", "Nuovo Passaggio"),
      description: "",
      type: "INCOME",
      flow: { amountSource: "CUSTOM", customAmount: 0 },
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

  const getDestinationValue = (step: StrategyStep): string => {
    if (step.flow.fundId) return `fund:${step.flow.fundId}`;
    if (step.flow.toAccountId) return `asset:${step.flow.toAccountId}`;
    return "";
  };

  const handleDestinationChange = (stepId: string, value: string) => {
    if (value.startsWith("asset:")) {
      updateFlow(stepId, {
        toAccountId: value.replace("asset:", ""),
        fundId: undefined,
      });
    } else if (value.startsWith("fund:")) {
      updateFlow(stepId, {
        fundId: value.replace("fund:", ""),
        toAccountId: undefined,
      });
    } else {
      updateFlow(stepId, { toAccountId: undefined, fundId: undefined });
    }
  };

  const handleIncomeSourceChange = (stepId: string, sourceId: string) => {
    // Manual Input Case
    if (sourceId === "manual" || !sourceId) {
      updateFlow(stepId, {
        incomeSourceId: undefined,
        amountSource: "CUSTOM",
      });
      return;
    }

    // Specific Income Source Case
    const source = configuration.incomeSources.find((s) => s.id === sourceId);
    if (!source) return;

    // Build all updates together to avoid state race condition
    const flowUpdates: Partial<StrategyStep["flow"]> = {
      incomeSourceId: source.id,
      amountSource: "INCOME_SOURCE",
      customAmount: source.expectedAmount,
    };

    // Auto-select destination if linked
    if (source.depositAssetId) {
      flowUpdates.toAccountId = source.depositAssetId;
    }

    // Calculate scheduled date if configured
    let scheduledDate: string | undefined;
    if (source.arrivalConfig?.dayStart) {
      const today = new Date();
      const targetDate = new Date(
        today.getFullYear(),
        today.getMonth(),
        source.arrivalConfig.dayStart,
        12
      );
      scheduledDate = targetDate.toISOString().split("T")[0];
    }

    // Update both flow and step in a single setState to avoid race condition
    setSteps(
      steps.map((s) =>
        s.id === stepId
          ? {
              ...s,
              flow: { ...s.flow, ...flowUpdates },
              ...(scheduledDate && { scheduledDate }),
            }
          : s
      )
    );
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
          {/* Strategy Name */}
          <Input
            label={t("strategy.editor.name_label", "Nome Strategia")}
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="e.g. Bancomat Inverso"
          />

          {/* Steps */}
          <div className="space-y-4">
            <div className="flex justify-between items-center">
              <label className="text-xs uppercase font-bold text-slate-500">
                {t("strategy.editor.steps_label", "Passaggi")}
              </label>
              <Button
                onClick={handleAddStep}
                variant="ghost"
                size="sm"
                icon={<Plus size={16} />}
                className="text-blue-400 hover:text-blue-300"
              >
                {t("strategy.editor.add_step", "Aggiungi Passaggio")}
              </Button>
            </div>

            {steps.map((step, index) => {
              // Today's date for default
              const today = new Date().toISOString().split("T")[0];

              return (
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
                  {/* Step Header */}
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
                        {t("strategy.editor.step", "Passaggio")} {index + 1}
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

                  {/* Name & Type Row */}
                  <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <Input
                      label={t("strategy.editor.step_label", "Etichetta")}
                      value={step.label}
                      onChange={(e) =>
                        updateStep(step.id, { label: e.target.value })
                      }
                      size="sm"
                    />
                    <Select
                      label={t("strategy.editor.step_type", "Tipo")}
                      value={step.type}
                      onChange={(e) =>
                        updateStep(step.id, {
                          type: e.target.value as StepType,
                        })
                      }
                      options={STEP_TYPE_OPTIONS}
                      size="sm"
                    />
                  </div>

                  {/* Description */}
                  <Input
                    value={step.description}
                    onChange={(e) =>
                      updateStep(step.id, { description: e.target.value })
                    }
                    placeholder={t(
                      "strategy.editor.step_desc",
                      "Descrizione (opzionale)"
                    )}
                    size="sm"
                  />

                  {/* Flow Config - Different based on step type */}
                  <div className="bg-slate-900/50 p-3 rounded-lg space-y-3">
                    {/* INCOME: Source Selection + Destination + Amount */}
                    {step.type === "INCOME" && (
                      <div className="space-y-3">
                        {/* Income Source Select */}
                        <Select
                          label={t(
                            "strategy.editor.income_source",
                            "Fonte Entrata"
                          )}
                          value={step.flow.incomeSourceId || "manual"}
                          onChange={(e) =>
                            handleIncomeSourceChange(step.id, e.target.value)
                          }
                          options={[
                            {
                              value: "manual",
                              label: t("common.manual", "Manuale"),
                            },
                            ...configuration.incomeSources.map((source) => ({
                              value: source.id,
                              label: `${source.label} (${source.expectedAmount}€)`,
                            })),
                          ]}
                          size="sm"
                        />

                        <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                          <Select
                            label={t(
                              "strategy.editor.destination",
                              "Asset Destinazione"
                            )}
                            value={step.flow.toAccountId || ""}
                            onChange={(e) =>
                              updateFlow(step.id, {
                                toAccountId: e.target.value || undefined,
                              })
                            }
                            options={assetOptions}
                            placeholder={`-- ${t(
                              "common.select",
                              "Seleziona"
                            )} --`}
                            size="sm"
                          />
                          <InputCurrency
                            label={t("strategy.editor.amount", "Importo")}
                            value={step.flow.customAmount || 0}
                            onChange={(val) =>
                              updateFlow(step.id, {
                                customAmount: val,
                                amountSource: step.flow.incomeSourceId
                                  ? "INCOME_SOURCE"
                                  : "CUSTOM",
                              })
                            }
                            size="sm"
                            disabled={!!step.flow.incomeSourceId} // Disable manual amount if linked to source? Or allow override? User usually wants precision. Let's disable to enforce sync, or allow verify. User request said "preimpostate". Let's allow edit but it detaches? No, simpler to keep readonly if source selected.
                          />
                        </div>
                      </div>
                    )}

                    {/* TRANSFER: Source Asset → Destination (Asset or Fund) + Manual Amount */}
                    {step.type === "TRANSFER" && (
                      <div className="space-y-3">
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                          <Select
                            label={t("strategy.editor.from", "Da")}
                            value={step.flow.fromAccountId || ""}
                            onChange={(e) =>
                              updateFlow(step.id, {
                                fromAccountId: e.target.value || undefined,
                              })
                            }
                            options={assetOptions}
                            placeholder={`-- ${t(
                              "common.select",
                              "Seleziona"
                            )} --`}
                            size="sm"
                          />
                          <div className="flex items-center justify-center pb-2">
                            <ArrowRight size={20} className="text-slate-500" />
                          </div>
                          <SelectGrouped
                            label={t("strategy.editor.to", "A")}
                            value={getDestinationValue(step)}
                            onChange={(e) =>
                              handleDestinationChange(step.id, e.target.value)
                            }
                            groups={destinationGroups}
                            placeholder={`-- ${t(
                              "common.select",
                              "Seleziona"
                            )} --`}
                            size="sm"
                          />
                        </div>
                        <div className="max-w-xs">
                          <InputCurrency
                            label={t("strategy.editor.amount", "Importo")}
                            value={step.flow.customAmount || 0}
                            onChange={(val) =>
                              updateFlow(step.id, {
                                customAmount: val,
                                amountSource: "CUSTOM",
                              })
                            }
                            size="sm"
                          />
                        </div>
                      </div>
                    )}

                    {/* EXPENSE: Source Asset + Manual Amount */}
                    {step.type === "EXPENSE" && (
                      <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <Select
                          label={t("strategy.editor.from", "Da Asset")}
                          value={step.flow.fromAccountId || ""}
                          onChange={(e) =>
                            updateFlow(step.id, {
                              fromAccountId: e.target.value || undefined,
                            })
                          }
                          options={assetOptions}
                          placeholder={`-- ${t(
                            "common.select",
                            "Seleziona"
                          )} --`}
                          size="sm"
                        />
                        <InputCurrency
                          label={t("strategy.editor.amount", "Importo")}
                          value={step.flow.customAmount || 0}
                          onChange={(val) =>
                            updateFlow(step.id, {
                              customAmount: val,
                              amountSource: "CUSTOM",
                            })
                          }
                          size="sm"
                        />
                      </div>
                    )}

                    {/* CHECK: Just select what to check */}
                    {step.type === "CHECK" && (
                      <div className="max-w-xs">
                        <SelectGrouped
                          label={t("strategy.editor.check_target", "Verifica")}
                          value={getDestinationValue(step)}
                          onChange={(e) =>
                            handleDestinationChange(step.id, e.target.value)
                          }
                          groups={destinationGroups}
                          placeholder={`-- ${t(
                            "common.select",
                            "Seleziona"
                          )} --`}
                          size="sm"
                        />
                      </div>
                    )}
                  </div>

                  {/* Date field for scheduling */}
                  <div className="bg-slate-900/50 p-3 rounded-lg">
                    <div className="flex items-center gap-4 min-h-[40px]">
                      <Toggle
                        checked={step.scheduledDate !== undefined}
                        onChange={(checked) => {
                          if (checked) {
                            // Enable custom date - set to today initially
                            updateStep(step.id, { scheduledDate: today });
                          } else {
                            // Disable custom date - clear it (means "today")
                            updateStep(step.id, { scheduledDate: undefined });
                          }
                        }}
                        label={t(
                          "strategy.editor.custom_date",
                          "Data personalizzata"
                        )}
                        size="sm"
                      />
                      {step.scheduledDate !== undefined && (
                        <Input
                          type="date"
                          value={step.scheduledDate}
                          onChange={(e) =>
                            updateStep(step.id, {
                              scheduledDate: e.target.value || today,
                            })
                          }
                          size="sm"
                          fullWidth={false}
                          className="w-40"
                        />
                      )}
                    </div>
                  </div>
                </div>
              );
            })}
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
          saveLabel={t("strategy.editor.save", "Salva Strategia")}
          cancelLabel={t("strategy.editor.cancel", "Annulla")}
          themeColor="emerald"
        />
      </div>
    </div>
  );
};

export default StrategyEditor;
