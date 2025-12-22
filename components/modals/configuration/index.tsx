import React, { useState, useEffect, useRef } from "react";
import { useFinance } from "../../../context/FinanceContext";
import {
  Settings,
  Save,
  ArrowRight,
  RotateCcw,
  FileDown,
  FileUp,
  Upload,
} from "lucide-react";
import {
  AssetAccount,
  IncomeSource,
  UserProfile,
  SinkingFund,
  ConfigExportData,
} from "../../../types";
import { StepIndicator } from "./UIComponents";
import { StepAssets } from "./StepAssets";
import { StepIncome } from "./StepIncome";
import { StepBudget } from "./StepBudget";
import { StepGarage } from "./StepGarage";
import { StepFunds } from "./StepFunds";
import { useTranslation } from "react-i18next";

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
  const [step, setStep] = useState(1);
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
      setStep(initialStep || 1);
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
        .slice(0, 10)}.json`;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    }, 500);

    onClose();
  };

  const handleExportConfig = () => {
    const configExport: ConfigExportData = {
      meta: { type: "CONFIG_ONLY", version: "2.4.0", timestamp: Date.now() },
      data: {
        assets: localAssets,
        incomeSources: localIncome,
        sinkingFunds: localFunds,
        profile: localProfile,
      },
    };
    const blob = new Blob([JSON.stringify(configExport, null, 2)], {
      type: "application/json",
    });
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.href = url;
    link.download = `VaultFlow_Preset_${new Date()
      .toISOString()
      .slice(0, 10)}.json`;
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
        <div className="bg-slate-50 dark:bg-slate-950 p-6 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center shrink-0">
          <div>
            <h2 className="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
              <Settings className="text-emerald-500" />
              {t("config.title")} {activeYear}
            </h2>
            <div className="flex gap-2 mt-2">
              <StepIndicator
                num={1}
                label={t("config.steps.assets")}
                active={step === 1}
                done={step > 1}
              />
              <StepIndicator
                num={2}
                label={t("config.steps.income")}
                active={step === 2}
                done={step > 2}
              />
              <StepIndicator
                num={3}
                label={t("config.steps.budget")}
                active={step === 3}
                done={step > 3}
              />
              <StepIndicator
                num={4}
                label={t("config.steps.garage")}
                active={step === 4}
                done={step > 4}
              />
              <StepIndicator
                num={5}
                label={t("config.steps.funds")}
                active={step === 5}
                done={step > 5}
              />
            </div>
          </div>
          <button
            onClick={onClose}
            className="text-slate-500 hover:text-slate-900 dark:hover:text-white transition-colors"
          >
            &times;
          </button>
        </div>

        {/* Scrollable Content */}
        <div className="p-6 overflow-y-auto custom-scrollbar flex-1 bg-slate-50/50 dark:bg-slate-950/50">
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
        </div>

        {/* Footer Actions */}
        <div className="p-6 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 flex flex-col md:flex-row gap-4 justify-between items-center shrink-0">
          <div className="flex items-center gap-3 w-full md:w-auto">
            {!isFirstRun && (
              <>
                <button
                  onClick={resetData}
                  className="text-xs text-rose-500 hover:text-rose-600 flex items-center gap-1 font-medium transition-colors px-2 py-1 hover:bg-rose-50 dark:hover:bg-rose-900/10 rounded"
                >
                  <RotateCcw size={12} /> {t("config.actions.reset")}
                </button>
                <div className="h-4 w-px bg-slate-300 dark:bg-slate-700 mx-1 hidden md:block"></div>
              </>
            )}

            {/* Import/Export Config Buttons */}
            <input
              type="file"
              accept=".json"
              ref={fileInputRef}
              className="hidden"
              onChange={handleImportConfig}
            />
            <button
              onClick={() => fileInputRef.current?.click()}
              className="text-xs text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 flex items-center gap-1 font-medium px-2 py-1 hover:bg-slate-200 dark:hover:bg-slate-800 rounded transition-colors"
              title="Importa Preset Configurazione"
            >
              <FileUp size={14} /> {t("config.actions.import")}
            </button>
            <button
              onClick={handleExportConfig}
              className="text-xs text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 flex items-center gap-1 font-medium px-2 py-1 hover:bg-slate-200 dark:hover:bg-slate-800 rounded transition-colors"
              title="Esporta Preset Configurazione"
            >
              <FileDown size={14} /> {t("config.actions.export")}
            </button>
          </div>

          <div className="flex gap-3 ml-auto w-full md:w-auto justify-end">
            {step > 1 && (
              <button
                onClick={() => setStep(step - 1)}
                className="px-4 py-2 text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white font-medium transition-colors"
              >
                {t("config.actions.back")}
              </button>
            )}
            {step < 5 ? (
              <button
                onClick={() => setStep(step + 1)}
                className="px-6 py-2 bg-slate-900 dark:bg-white text-white dark:text-slate-900 rounded-lg font-bold flex items-center gap-2 hover:opacity-90 transition-opacity"
              >
                {t("config.actions.next")} <ArrowRight size={16} />
              </button>
            ) : (
              <button
                onClick={handleSave}
                className="px-6 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg font-bold shadow-lg shadow-emerald-500/20 flex items-center gap-2 hover:scale-[1.02] transition-transform"
              >
                <Save size={16} /> {t("config.actions.save")}
              </button>
            )}
          </div>
        </div>
      </div>
    </div>
  );
};

export default ConfigurationModal;
