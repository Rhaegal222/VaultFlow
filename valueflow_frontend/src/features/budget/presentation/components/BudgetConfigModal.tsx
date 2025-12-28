import React, { useState, useEffect } from "react";
import { useTranslation } from "react-i18next";
import { Settings, X, AlertTriangle } from "lucide-react";
import { ModalFooter, Select, InputCurrency, InfoBox, Button } from "@/core/ui";
import { useAssets } from "@/features/assets/application/useAssets";
import { useFinance } from "@context/FinanceContext";
import { AssetType } from "@/features/assets/domain/types";
import { BudgetAllocationType } from "../../domain/types";
import { formatCurrency } from "@/shared/utils";
import i18n from "@/core/i18n";

interface BudgetConfigModalProps {
  isOpen: boolean;
  onClose: () => void;
}

/**
 * Modal for configuring budget settings:
 * - Link ALLOCATION asset
 * - Set allocation type (20%, 10%, fixed)
 * Synced bidirectionally with Strategy module
 */
const BudgetConfigModal: React.FC<BudgetConfigModalProps> = ({
  isOpen,
  onClose,
}) => {
  const { t } = useTranslation();
  const { assets } = useAssets();
  const { configuration, updateConfiguration } = useFinance();

  // Get current budget config
  const currentConfig = configuration.profile?.lifestyle?.budgetConfig;

  // Local state
  const [selectedAssetId, setSelectedAssetId] = useState<string>(
    currentConfig?.budgetAssetId || ""
  );
  const [allocationType, setAllocationType] = useState<BudgetAllocationType>(
    currentConfig?.allocationType || BudgetAllocationType.FIXED
  );
  const [fixedAmount, setFixedAmount] = useState<number>(
    currentConfig?.fixedAmount || 500
  );

  // Filter ALLOCATION type assets
  const allocationAssets = assets.filter(
    (a) => a.type === AssetType.ALLOCATION
  );

  // Get monthly income for percentage calculations
  const monthlyIncome =
    configuration.incomeSources?.reduce(
      (sum, inc) => sum + (inc.expectedAmount || 0),
      0
    ) || 0;
  const percentage20Amount = monthlyIncome * 0.2;
  const percentage10Amount = monthlyIncome * 0.1;

  // Calculate final amount based on allocation type
  const calculatedAmount =
    allocationType === BudgetAllocationType.PERCENTAGE_20
      ? percentage20Amount
      : allocationType === BudgetAllocationType.PERCENTAGE_10
      ? percentage10Amount
      : fixedAmount;

  // Check if budget exceeds income
  const budgetExceedsIncome =
    calculatedAmount > monthlyIncome && monthlyIncome > 0;

  // Sync local state when config changes
  useEffect(() => {
    if (currentConfig) {
      setSelectedAssetId(currentConfig.budgetAssetId || "");
      setAllocationType(
        currentConfig.allocationType || BudgetAllocationType.FIXED
      );
      setFixedAmount(currentConfig.fixedAmount || 500);
    }
  }, [currentConfig]);

  const handleSave = () => {
    const newConfig = {
      ...currentConfig,
      budgetAssetId: selectedAssetId || undefined,
      allocationType,
      fixedAmount:
        allocationType === BudgetAllocationType.FIXED ? fixedAmount : undefined,
      monthlyExpenses: currentConfig?.monthlyExpenses || {},
    };

    // Update configuration (synced across modules via FinanceContext)
    updateConfiguration({
      profile: {
        ...configuration.profile,
        lifestyle: {
          ...configuration.profile?.lifestyle,
          budgetConfig: newConfig,
        },
      },
    });

    onClose();
  };

  if (!isOpen) return null;

  // Build asset options for Select
  const assetOptions = allocationAssets.map((a) => ({
    value: a.id,
    label: a.name,
  }));

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm animate-in fade-in duration-300">
      <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden flex flex-col">
        {/* Header - Same pattern as ExpenseModal and SubscriptionModal */}
        <div className="bg-slate-50 dark:bg-slate-950 p-5 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center shrink-0">
          <div className="flex items-center gap-3">
            <div className="p-2 bg-blue-500/10 rounded-lg">
              <Settings className="text-blue-500" size={20} />
            </div>
            <div>
              <h2 className="text-lg font-bold text-slate-900 dark:text-white">
                {t("budget.modal.config.title", "Configurazione Budget")}
              </h2>
              <p className="text-xs text-slate-500">
                {t(
                  "budget.modal.config.subtitle",
                  "Configura il tuo budget mensile"
                )}
              </p>
            </div>
          </div>
          <Button
            onClick={onClose}
            variant="ghost"
            icon={<X size={24} />}
            className="text-slate-500 hover:text-slate-900 dark:hover:text-white transition-colors w-auto h-auto p-0"
          />
        </div>

        {/* Body */}
        <div className="p-6 space-y-5">
          {/* Asset Selection */}
          <div>
            <label className="text-[10px] uppercase font-bold text-slate-400 mb-2 block">
              {t("budget.modal.config.asset_label", "Conto Accantonamento")}
            </label>
            {allocationAssets.length === 0 ? (
              <div className="flex items-center gap-3 p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-xl">
                <AlertTriangle className="text-amber-500" size={20} />
                <p className="text-sm text-amber-700 dark:text-amber-300">
                  {t(
                    "budget.modal.config.no_asset_warning",
                    "Nessun conto di accantonamento trovato."
                  )}
                </p>
              </div>
            ) : (
              <Select
                value={selectedAssetId}
                onChange={(e) => setSelectedAssetId(e.target.value)}
                options={[
                  {
                    value: "",
                    label: t(
                      "budget.modal.config.asset_placeholder",
                      "Seleziona un conto"
                    ),
                  },
                  ...assetOptions,
                ]}
              />
            )}
          </div>

          {/* Allocation Type */}
          <div>
            <label className="text-[10px] uppercase font-bold text-slate-400 mb-3 block">
              {t("budget.modal.config.allocation_label", "Allocazione Mensile")}
            </label>
            <div className="space-y-2">
              {/* 20% option */}
              <label
                className={`flex items-center justify-between p-4 rounded-xl border cursor-pointer transition-all ${
                  allocationType === BudgetAllocationType.PERCENTAGE_20
                    ? "bg-blue-50 dark:bg-blue-900/20 border-blue-500"
                    : "bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 hover:border-blue-300"
                }`}
              >
                <div className="flex items-center gap-3">
                  <input
                    type="radio"
                    name="allocationType"
                    checked={
                      allocationType === BudgetAllocationType.PERCENTAGE_20
                    }
                    onChange={() =>
                      setAllocationType(BudgetAllocationType.PERCENTAGE_20)
                    }
                    className="w-4 h-4 text-blue-600"
                  />
                  <span className="font-medium text-slate-700 dark:text-slate-200">
                    {t(
                      "budget.modal.config.percentage_20",
                      "20% delle entrate"
                    )}
                  </span>
                </div>
                <span className="text-sm font-mono text-slate-500 dark:text-slate-400">
                  {formatCurrency(percentage20Amount, i18n.language)}
                </span>
              </label>

              {/* 10% option */}
              <label
                className={`flex items-center justify-between p-4 rounded-xl border cursor-pointer transition-all ${
                  allocationType === BudgetAllocationType.PERCENTAGE_10
                    ? "bg-blue-50 dark:bg-blue-900/20 border-blue-500"
                    : "bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 hover:border-blue-300"
                }`}
              >
                <div className="flex items-center gap-3">
                  <input
                    type="radio"
                    name="allocationType"
                    checked={
                      allocationType === BudgetAllocationType.PERCENTAGE_10
                    }
                    onChange={() =>
                      setAllocationType(BudgetAllocationType.PERCENTAGE_10)
                    }
                    className="w-4 h-4 text-blue-600"
                  />
                  <span className="font-medium text-slate-700 dark:text-slate-200">
                    {t(
                      "budget.modal.config.percentage_10",
                      "10% delle entrate"
                    )}
                  </span>
                </div>
                <span className="text-sm font-mono text-slate-500 dark:text-slate-400">
                  {formatCurrency(percentage10Amount, i18n.language)}
                </span>
              </label>

              {/* Fixed amount option */}
              <label
                className={`flex items-center justify-between p-4 rounded-xl border cursor-pointer transition-all ${
                  allocationType === BudgetAllocationType.FIXED
                    ? "bg-blue-50 dark:bg-blue-900/20 border-blue-500"
                    : "bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 hover:border-blue-300"
                }`}
              >
                <div className="flex items-center gap-3">
                  <input
                    type="radio"
                    name="allocationType"
                    checked={allocationType === BudgetAllocationType.FIXED}
                    onChange={() =>
                      setAllocationType(BudgetAllocationType.FIXED)
                    }
                    className="w-4 h-4 text-blue-600"
                  />
                  <span className="font-medium text-slate-700 dark:text-slate-200">
                    {t("budget.modal.config.fixed_amount", "Importo fisso")}
                  </span>
                </div>
                {allocationType === BudgetAllocationType.FIXED && (
                  <div className="w-32">
                    <InputCurrency
                      value={fixedAmount}
                      onChange={(val) => setFixedAmount(val)}
                      size="sm"
                    />
                  </div>
                )}
              </label>
            </div>
          </div>

          {/* Budget Exceeds Income Warning */}
          {budgetExceedsIncome && (
            <InfoBox variant="warning">
              {t(
                "budget.modal.config.budget_exceeds_income",
                "Attenzione: il budget supera il totale delle entrate mensili!"
              )}
            </InfoBox>
          )}

          {/* Sync Info */}
          <InfoBox variant="info">
            {t(
              "budget.modal.config.sync_info",
              "Questa configurazione è sincronizzata con il modulo Strategia."
            )}
          </InfoBox>
        </div>

        {/* Footer - Same pattern as other modals */}
        <ModalFooter
          onSave={handleSave}
          onCancel={onClose}
          themeColor="blue"
          saveLabel={t("defaults.save", "Salva")}
        />
      </div>
    </div>
  );
};

export default BudgetConfigModal;
