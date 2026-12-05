"use client";

import React, { useState, useEffect, useRef } from "react";
import { useFinance } from "../../../context/FinanceContext";
import {
  Settings,
  Save,
  ArrowRight,
  RotateCcw,
  FileDown,
  FileUp,
} from "lucide-react";
import {
  AssetAccount,
  IncomeSource,
  UserProfile,
  SinkingFund,
  ConfigExportData,
} from "../../../types";
import { Button, Stepper } from "../../../core/ui";
import { StepAssets } from "./StepAssets";
import { StepIncome } from "./StepIncome";
import { StepBudget } from "./StepBudget";
import { StepGarage } from "./StepGarage";
import { StepFunds } from "./StepFunds";
import { StepRegion } from "./StepRegion";
import { useTranslation } from "react-i18next";
import { StepCloud } from "./StepCloud";

interface ConfigurationModalProps {
  isOpen: boolean;
  onClose: () => void;
  initialStep?: number;
}

const ConfigurationModal: React.FC<ConfigurationModalProps> = ({
  isOpen,
  onClose,
  initialStep,
}) => {
  const {
    configuration,
    financials,
    initializeYear,
    isFirstRun,
    resetData,
    activeYear,
    updateConfiguration,
    exportSession,
  } = useFinance();
  const [step, setStep] = useState(0);
  const fileInputRef = useRef<HTMLInputElement>(null);
  const { t } = useTranslation();

  // Temporary State for "Stateless" wizard
  const [localAssets, setLocalAssets] = useState<AssetAccount[]>([]);
  const [localIncome, setLocalIncome] = useState<IncomeSource[]>([]);
  const [localFunds, setLocalFunds] = useState<SinkingFund[]>([]);
  const [localProfile, setLocalProfile] = useState<UserProfile>(
    configuration.profile
  );

  const [assetBalances, setAssetBalances] = useState<Record<string, number>>(
    {}
  );
  const [fundBalances, setFundBalances] = useState<Record<string, number>>({});

  useEffect(() => {
    if (isOpen) {
      setLocalAssets(configuration.assets || []);
      setLocalIncome(configuration.incomeSources || []);
      setLocalFunds(configuration.sinkingFunds || []);
      setLocalProfile(JSON.parse(JSON.stringify(configuration.profile)));

      setAssetBalances(financials.assetBalances || {});
      setFundBalances(financials.fundBalances || {});
      setStep(initialStep ?? 0);
    }
  }, [isOpen, financials, configuration, initialStep]);

  const handleSave = () => {
    // 1. Update Core Data
    updateConfiguration({
      assets: localAssets,
      incomeSources: localIncome,
      sinkingFunds: localFunds,
      profile: localProfile,
    });
    // 2. Init balances
    initializeYear(assetBalances, fundBalances, localProfile);

    // 3. Auto-Download Backup (Zero-Data Enforcement)
    setTimeout(() => {
      const data = exportSession();
      // Construct the latest object manually to ensure download has what we just set
      const currentDataToExport = {
        ...data,
        yearsData: {
          ...data.yearsData,
          [activeYear]: {
            ...data.yearsData[activeYear],
            configuration: {
              ...data.yearsData[activeYear].configuration,
              assets: localAssets,
              incomeSources: localIncome,
              sinkingFunds: localFunds,
              profile: localProfile,
            },
            financials: {
              ...data.yearsData[activeYear].financials,
              assetBalances,
              fundBalances,
            },
          },
        },
      };

      const blob = new Blob([JSON.stringify(currentDataToExport, null, 2)], {
        type: "application/json",
      });
      const url = URL.createObjectURL(blob);
      const link = document.createElement("a");
      link.href = url;
      link.download = `VaultFlow_INIT_${new Date()
        .toISOString()
        .slice(0, 10)}.vaultflow`;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    }, 500);

    onClose();
  };

  const handleExportConfig = () => {
    // Get dashboard layout from localStorage
    let dashboardLayout: Record<string, unknown> | undefined;
    try {
      const savedLayout = localStorage.getItem("dashboard_layout");
      if (savedLayout) {
        dashboardLayout = JSON.parse(savedLayout);
      }
    } catch (e) {
      console.warn("Failed to read dashboard layout from localStorage", e);
    }

    const configExport: ConfigExportData = {
      meta: { type: "CONFIG_ONLY", version: "2.4.0", timestamp: Date.now() },
      data: {
        assets: localAssets,
        incomeSources: localIncome,
        sinkingFunds: localFunds,
        profile: localProfile,
      },
      ...(dashboardLayout && { dashboardLayout }),
    };
    const blob = new Blob([JSON.stringify(configExport, null, 2)], {
      type: "application/json",
    });
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.href = url;
    link.download = `VaultFlow_Preset_${new Date()
      .toISOString()
      .slice(0, 10)}.vaultflow`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  };

  const handleImportConfig = (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = (event) => {
      try {
        const json = JSON.parse(event.target?.result as string);

        if (json.meta?.type !== "CONFIG_ONLY") {
          alert(
            "Errore: Il file selezionato non è un preset di configurazione valido (Manca meta.type='CONFIG_ONLY')."
          );
          return;
        }

        const data = json.data;
        if (data.assets) {
          setLocalAssets(data.assets);
          // Reset balances for new structure
          const newBalances: Record<string, number> = {};
          data.assets.forEach((a: AssetAccount) => (newBalances[a.id] = 0));
          setAssetBalances(newBalances);
        }
        if (data.incomeSources) setLocalIncome(data.incomeSources);
        if (data.sinkingFunds) {
          setLocalFunds(data.sinkingFunds);
          const newFundBalances: Record<string, number> = {};
          data.sinkingFunds.forEach(
            (f: SinkingFund) => (newFundBalances[f.id] = 0)
          );
          setFundBalances(newFundBalances);
        }
        if (data.profile) setLocalProfile(data.profile);

        // Import dashboard layout if present
        if (json.dashboardLayout) {
          try {
            localStorage.setItem(
              "dashboard_layout",
              JSON.stringify(json.dashboardLayout)
            );
            console.log("Dashboard layout imported from .vaultflow file");
          } catch (e) {
            console.warn("Failed to save dashboard layout to localStorage", e);
          }
        }

        alert("Preset configurazione importato con successo!");
      } catch (err) {
        console.error(err);
        alert("Errore durante la lettura del file.");
      }
    };
    reader.readAsText(file);
    // Reset input
    if (fileInputRef.current) fileInputRef.current.value = "";
  };

  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
      <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-4xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        {/* Header */}
        <div className="bg-slate-50 dark:bg-slate-950 px-6 pt-5 pb-4 border-b border-slate-200 dark:border-slate-800 flex justify-between items-start shrink-0">
          <div className="flex-1">
            <h2 className="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2 mb-4">
              <Settings className="text-emerald-500" />
              {t("config.title")} {activeYear}
            </h2>
            <Stepper
              steps={[
                { num: 0, label: t("config.steps.region", "Regione") },
                { num: 1, label: t("config.steps.assets") },
                { num: 2, label: t("config.steps.income") },
                { num: 3, label: t("config.steps.budget") },
                { num: 4, label: t("config.steps.garage") },
                { num: 5, label: t("config.steps.funds") },
                { num: 6, label: "Cloud" },
              ]}
              currentStep={step}
              onStepClick={(s) => setStep(s)}
            />
          </div>
          <Button
            onClick={onClose}
            variant="ghost"
            icon={<span className="text-2xl">&times;</span>}
            className="text-slate-500 hover:text-slate-900 dark:hover:text-white transition-colors h-auto w-auto p-1"
          />
        </div>

        {/* Scrollable Content */}
        <div className="p-6 overflow-y-auto custom-scrollbar flex-1 bg-slate-50/50 dark:bg-slate-950/50">
          {step === 0 && <StepRegion />}

          {step === 1 && (
            <StepAssets
              assets={localAssets}
              balances={assetBalances}
              onUpdateAssets={setLocalAssets}
              onUpdateBalances={setAssetBalances}
            />
          )}

          {step === 2 && (
            <StepIncome income={localIncome} onUpdateIncome={setLocalIncome} />
          )}

          {step === 3 && (
            <StepBudget
              profile={localProfile}
              onUpdateProfile={setLocalProfile}
            />
          )}

          {step === 4 && (
            <StepGarage
              profile={localProfile}
              onUpdateProfile={setLocalProfile}
            />
          )}

          {step === 5 && (
            <StepFunds
              funds={localFunds}
              fundBalances={fundBalances}
              onUpdateFunds={setLocalFunds}
              onUpdateFundBalances={setFundBalances}
            />
          )}

          {step === 6 && (
            <div className="max-w-2xl mx-auto">
              <StepCloud />
            </div>
          )}
        </div>

        {/* Footer Actions */}
        <div className="p-6 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 flex flex-col md:flex-row gap-4 justify-between items-center shrink-0">
          <div className="flex items-center gap-3 w-full md:w-auto">
            {!isFirstRun && (
              <>
                <Button
                  onClick={resetData}
                  variant="ghost"
                  size="sm"
                  icon={<RotateCcw size={12} />}
                  className="text-white bg-rose-500 hover:bg-rose-600 dark:bg-rose-600 dark:hover:bg-rose-500 text-xs px-2 py-1 h-auto"
                >
                  {t("config.actions.reset")}
                </Button>
                <div className="h-4 w-px bg-slate-300 dark:bg-slate-700 mx-1 hidden md:block"></div>
              </>
            )}

            {/* Import/Export Config Buttons */}
            <input
              type="file"
              accept=".vaultflow"
              ref={fileInputRef}
              className="hidden"
              onChange={handleImportConfig}
            />
            <Button
              onClick={() => fileInputRef.current?.click()}
              variant="ghost"
              size="sm"
              icon={<FileUp size={14} />}
              className="text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 text-xs px-2 py-1 h-auto"
              title="Importa Preset Configurazione"
            >
              {t("config.actions.import")}
            </Button>
            <Button
              onClick={handleExportConfig}
              variant="ghost"
              size="sm"
              icon={<FileDown size={14} />}
              className="text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 text-xs px-2 py-1 h-auto"
              title="Esporta Preset Configurazione"
            >
              {t("config.actions.export")}
            </Button>
          </div>

          <div className="flex gap-3 ml-auto w-full md:w-auto justify-end">
            {step > 0 && (
              <Button
                onClick={() => setStep(step - 1)}
                variant="secondary"
                className="min-w-[120px]"
              >
                {t("config.actions.back")}
              </Button>
            )}
            {step < 6 ? (
              <Button
                onClick={() => setStep(step + 1)}
                variant="primary"
                className="min-w-[120px]"
              >
                <span className="flex items-center gap-2">
                  {t("config.actions.next")} <ArrowRight size={16} />
                </span>
              </Button>
            ) : (
              <Button
                onClick={handleSave}
                variant="primary"
                color="emerald"
                className="min-w-[120px]"
              >
                <span className="flex items-center gap-2">
                  <Save size={16} /> {t("config.actions.save")}
                </span>
              </Button>
            )}
          </div>
        </div>
      </div>
    </div>
  );
};

export default ConfigurationModal;
