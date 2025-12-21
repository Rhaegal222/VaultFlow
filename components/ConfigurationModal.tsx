import React, { useState, useEffect } from 'react';
import { useFinance } from '../context/FinanceContext';
import { formatCurrency, formatPercentage } from '../services/financeService';
import { Settings, Save, ArrowRight, Wallet, Percent, CheckCircle2, RotateCcw, Plus, Trash2, Coins, TrendingUp } from 'lucide-react';
import { AssetAccount, AssetType, IncomeSource, UserProfile } from '../types';

interface ConfigurationModalProps {
  isOpen: boolean;
  onClose: () => void;
}

const ConfigurationModal: React.FC<ConfigurationModalProps> = ({ isOpen, onClose }) => {
  const { configuration, financials, initializeYear, isFirstRun, resetData, activeYear, updateConfiguration } = useFinance();
  const [step, setStep] = useState(1);

  // Temporary State for Editing
  const [localAssets, setLocalAssets] = useState<AssetAccount[]>([]);
  const [localIncome, setLocalIncome] = useState<IncomeSource[]>([]);
  const [localBalances, setLocalBalances] = useState<Record<string, number>>({});
  const [localProfile, setLocalProfile] = useState<UserProfile>(configuration.profile);
  const [garage, setGarage] = useState(0);

  useEffect(() => {
    if (isOpen) {
      setLocalAssets(configuration.assets);
      setLocalIncome(configuration.incomeSources);
      setLocalBalances(financials.assetBalances);
      setLocalProfile(configuration.profile);
      setGarage(financials.carFundBalance);
      setStep(1);
    }
  }, [isOpen, financials, configuration]);

  const handleSave = () => {
    updateConfiguration({
        assets: localAssets,
        incomeSources: localIncome,
        profile: localProfile
    });
    
    initializeYear(localBalances, garage, localProfile);
    onClose();
  };

  const addAsset = () => {
      const newAsset: AssetAccount = {
          id: crypto.randomUUID(),
          name: 'Nuovo Conto',
          type: AssetType.LIQUIDITY,
          trackingEnabled: true,
          interestConfig: { enabled: false, annualRate: 0 }
      };
      setLocalAssets([...localAssets, newAsset]);
      setLocalBalances({...localBalances, [newAsset.id]: 0});
  };

  const removeAsset = (id: string) => {
      setLocalAssets(localAssets.filter(a => a.id !== id));
      const newBals = { ...localBalances };
      delete newBals[id];
      setLocalBalances(newBals);
  };

  const addIncome = () => {
      const newInc: IncomeSource = {
          id: crypto.randomUUID(),
          label: 'Nuova Entrata',
          expectedAmount: 0,
          frequency: 'MONTHLY',
          isStandard: true
      };
      setLocalIncome([...localIncome, newInc]);
  };

  const removeIncome = (id: string) => {
      setLocalIncome(localIncome.filter(i => i.id !== id));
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
              Configuratore {activeYear}
            </h2>
            <div className="flex gap-2 mt-2">
              <StepIndicator num={1} label="Asset & Saldi" active={step === 1} done={step > 1} />
              <StepIndicator num={2} label="Entrate" active={step === 2} done={step > 2} />
              <StepIndicator num={3} label="Spese & Obiettivi" active={step === 3} done={step > 3} />
            </div>
          </div>
          <button onClick={onClose} className="text-slate-500 hover:text-slate-900 dark:hover:text-white transition-colors">
            &times;
          </button>
        </div>

        {/* Scrollable Content */}
        <div className="p-6 overflow-y-auto custom-scrollbar flex-1 bg-slate-50/50 dark:bg-slate-950/50">
          
          {/* STEP 1: DYNAMIC ASSETS */}
          {step === 1 && (
            <div className="space-y-6 animate-in slide-in-from-right-4 fade-in duration-300">
               <div className="flex justify-between items-center">
                   <h3 className="text-lg font-bold text-slate-800 dark:text-slate-200">Asset & Conti</h3>
                   <button onClick={addAsset} className="text-xs bg-emerald-600 hover:bg-emerald-500 text-white px-3 py-1.5 rounded-lg flex items-center gap-1">
                       <Plus size={14}/> Aggiungi Asset
                   </button>
               </div>
               
               <div className="grid grid-cols-1 gap-4">
                  {localAssets.map(asset => (
                      <div key={asset.id} className="bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 flex flex-col md:flex-row gap-4 items-start md:items-center shadow-sm">
                          <div className="flex-1 w-full">
                              <label className="text-xs text-slate-500 mb-1 block">Nome Asset</label>
                              <input 
                                value={asset.name} 
                                onChange={e => setLocalAssets(localAssets.map(a => a.id === asset.id ? {...a, name: e.target.value} : a))}
                                className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded px-2 py-1 text-sm"
                              />
                          </div>
                          
                          <div className="w-full md:w-32">
                              <label className="text-xs text-slate-500 mb-1 block">Tipo</label>
                              <select 
                                value={asset.type} 
                                onChange={e => setLocalAssets(localAssets.map(a => a.id === asset.id ? {...a, type: e.target.value as AssetType} : a))}
                                className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded px-2 py-1 text-sm"
                              >
                                  <option value={AssetType.LIQUIDITY}>Liquidità</option>
                                  <option value={AssetType.INVESTMENT}>Investimento</option>
                                  <option value={AssetType.PHYSICAL}>Fisico</option>
                                  <option value={AssetType.CRYPTO}>Crypto</option>
                              </select>
                          </div>

                          <div className="w-full md:w-32">
                              <label className="text-xs text-slate-500 mb-1 block">Saldo Iniziale</label>
                              <input 
                                type="number"
                                value={localBalances[asset.id] || 0} 
                                onChange={e => setLocalBalances({...localBalances, [asset.id]: Number(e.target.value)})}
                                className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded px-2 py-1 text-sm font-mono text-right"
                              />
                          </div>
                          
                          <div className="w-full md:w-24">
                              <label className="text-xs text-slate-500 mb-1 block flex items-center gap-1">Tasso Netto <Percent size={10}/></label>
                              <input 
                                type="number"
                                step="0.01"
                                placeholder="0.00"
                                value={asset.interestConfig.enabled ? (asset.interestConfig.annualRate * 100) : ''} 
                                onChange={e => setLocalAssets(localAssets.map(a => a.id === asset.id ? {...a, interestConfig: { enabled: true, annualRate: Number(e.target.value)/100 }} : a))}
                                className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded px-2 py-1 text-sm text-right"
                              />
                          </div>

                          <div className="flex items-center pt-5">
                                <button onClick={() => removeAsset(asset.id)} className="text-slate-400 hover:text-rose-500">
                                    <Trash2 size={18} />
                                </button>
                          </div>
                      </div>
                  ))}
               </div>
               
               <div className="mt-8 border-t border-slate-200 dark:border-slate-800 pt-6">
                    <h4 className="text-sm font-bold text-slate-600 dark:text-slate-400 mb-3">Fondi Speciali (Saldi Ereditati)</h4>
                    <div className="bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 max-w-xs">
                        <label className="text-xs text-slate-500 mb-1 block">Fondo {localProfile.vehicle.modelName}</label>
                        <input 
                           type="number"
                           value={garage} 
                           onChange={e => setGarage(Number(e.target.value))}
                           className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded px-2 py-1 text-sm font-mono text-right"
                        />
                    </div>
               </div>
            </div>
          )}

          {/* STEP 2: DYNAMIC INCOME */}
          {step === 2 && (
             <div className="space-y-6 animate-in slide-in-from-right-4 fade-in duration-300">
                <div className="flex justify-between items-center">
                   <h3 className="text-lg font-bold text-slate-800 dark:text-slate-200">Fonti di Reddito</h3>
                   <button onClick={addIncome} className="text-xs bg-emerald-600 hover:bg-emerald-500 text-white px-3 py-1.5 rounded-lg flex items-center gap-1">
                       <Plus size={14}/> Aggiungi Fonte
                   </button>
               </div>

               <div className="grid grid-cols-1 gap-4">
                  {localIncome.map(inc => (
                      <div key={inc.id} className="bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 flex flex-col md:flex-row gap-4 items-start md:items-center shadow-sm relative overflow-hidden">
                          {inc.isStandard && <div className="absolute top-0 right-0 w-2 h-full bg-emerald-500"></div>}
                          
                          <div className="flex-1 w-full">
                              <label className="text-xs text-slate-500 mb-1 block">Etichetta</label>
                              <input 
                                value={inc.label} 
                                onChange={e => setLocalIncome(localIncome.map(i => i.id === inc.id ? {...i, label: e.target.value} : i))}
                                className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded px-2 py-1 text-sm"
                              />
                          </div>

                          <div className="w-full md:w-32">
                              <label className="text-xs text-slate-500 mb-1 block">Importo Previsto</label>
                              <input 
                                type="number"
                                value={inc.expectedAmount} 
                                onChange={e => setLocalIncome(localIncome.map(i => i.id === inc.id ? {...i, expectedAmount: Number(e.target.value)} : i))}
                                className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded px-2 py-1 text-sm font-mono text-right"
                              />
                          </div>

                          <div className="w-full md:w-32">
                              <label className="text-xs text-slate-500 mb-1 block">Frequenza</label>
                              <select 
                                value={inc.frequency} 
                                onChange={e => setLocalIncome(localIncome.map(i => i.id === inc.id ? {...i, frequency: e.target.value as any} : i))}
                                className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded px-2 py-1 text-sm"
                              >
                                  <option value="MONTHLY">Mensile</option>
                                  <option value="QUARTERLY">Trimestrale</option>
                                  <option value="ANNUAL">Annuale</option>
                              </select>
                          </div>

                          <div className="flex items-center gap-2 pt-5">
                             <input 
                                type="checkbox" 
                                checked={inc.isStandard} 
                                onChange={e => setLocalIncome(localIncome.map(i => i.id === inc.id ? {...i, isStandard: e.target.checked} : i))}
                                className="w-4 h-4 accent-emerald-500"
                             />
                             <span className="text-xs text-slate-500">Standard?</span>
                          </div>

                          <div className="flex items-center pt-5">
                                <button onClick={() => removeIncome(inc.id)} className="text-slate-400 hover:text-rose-500">
                                    <Trash2 size={18} />
                                </button>
                          </div>
                      </div>
                  ))}
               </div>

               <div className="bg-emerald-500/10 border border-emerald-500/20 p-4 rounded-lg text-sm text-emerald-800 dark:text-emerald-300">
                   <strong>Reddito Mensile Standard:</strong> {formatCurrency(localIncome.filter(i => i.isStandard && i.frequency === 'MONTHLY').reduce((sum, i) => sum + i.expectedAmount, 0))}
               </div>
             </div>
          )}

          {/* STEP 3: LIFESTYLE & TARGETS */}
          {step === 3 && (
            <div className="space-y-6 animate-in slide-in-from-right-4 fade-in duration-300">
                <div className="bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
                    <h3 className="text-lg font-bold text-slate-800 dark:text-slate-200 mb-4 flex items-center gap-2"><Wallet size={20}/> Costi Veicolo</h3>
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <InputCurrency label="Nome Modello" type="text" value={localProfile.vehicle.modelName} onChange={(v: string) => setLocalProfile({...localProfile, vehicle: {...localProfile.vehicle, modelName: v}})} />
                        <InputCurrency label="Target Risparmio Nuova Auto" value={localProfile.vehicle.savingTarget} onChange={(v: number) => setLocalProfile({...localProfile, vehicle: {...localProfile.vehicle, savingTarget: v}})} />
                        <InputCurrency label="Bollo Annuale" value={localProfile.vehicle.costs.bollo} onChange={(v: number) => setLocalProfile({...localProfile, vehicle: {...localProfile.vehicle, costs: {...localProfile.vehicle.costs, bollo: v}}})} />
                        <InputCurrency label="Assicurazione" value={localProfile.vehicle.costs.insurance} onChange={(v: number) => setLocalProfile({...localProfile, vehicle: {...localProfile.vehicle, costs: {...localProfile.vehicle.costs, insurance: v}}})} />
                        <InputCurrency label="Revisione" value={localProfile.vehicle.costs.revision} onChange={(v: number) => setLocalProfile({...localProfile, vehicle: {...localProfile.vehicle, costs: {...localProfile.vehicle.costs, revision: v}}})} />
                        <InputCurrency label="Imprevisti Mensili" value={localProfile.vehicle.costs.monthlyUnforeseen} onChange={(v: number) => setLocalProfile({...localProfile, vehicle: {...localProfile.vehicle, costs: {...localProfile.vehicle.costs, monthlyUnforeseen: v}}})} />
                    </div>
                </div>

                <div className="bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
                    <h3 className="text-lg font-bold text-slate-800 dark:text-slate-200 mb-4 flex items-center gap-2"><Coins size={20}/> Lifestyle</h3>
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <InputCurrency label="Abbonamenti Fissi (Mese)" value={localProfile.lifestyle.subscriptions} onChange={(v: number) => setLocalProfile({...localProfile, lifestyle: {...localProfile.lifestyle, subscriptions: v}})} />
                        <InputCurrency label="Budget Variabile (Mese)" value={localProfile.lifestyle.dailyBudget} onChange={(v: number) => setLocalProfile({...localProfile, lifestyle: {...localProfile.lifestyle, dailyBudget: v}})} />
                    </div>
                </div>
            </div>
          )}

        </div>

        {/* Footer Actions */}
        <div className="p-6 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 flex justify-between items-center shrink-0">
          {!isFirstRun && (
            <button onClick={resetData} className="text-xs text-rose-500 hover:text-rose-600 flex items-center gap-1">
               <RotateCcw size={12}/> Reset App
            </button>
          )}
          <div className="flex gap-3 ml-auto">
            {step > 1 && (
               <button onClick={() => setStep(step - 1)} className="px-4 py-2 text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
                 Indietro
               </button>
            )}
            {step < 3 ? (
               <button onClick={() => setStep(step + 1)} className="px-6 py-2 bg-slate-900 dark:bg-white text-white dark:text-slate-900 rounded-lg font-bold flex items-center gap-2 hover:opacity-90 transition-opacity">
                 Avanti <ArrowRight size={16} />
               </button>
            ) : (
               <button onClick={handleSave} className="px-6 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg font-bold shadow-lg shadow-emerald-500/20 flex items-center gap-2">
                 <Save size={16} /> Salva Configurazione
               </button>
            )}
          </div>
        </div>

      </div>
    </div>
  );
};

const StepIndicator = ({ num, label, active, done }: any) => (
  <div className={`flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold transition-colors ${active ? 'bg-emerald-500 text-white' : done ? 'bg-emerald-500/20 text-emerald-600 dark:text-emerald-400' : 'bg-slate-200 dark:bg-slate-800 text-slate-500'}`}>
     <span className="w-4 h-4 rounded-full bg-black/20 flex items-center justify-center text-[9px]">{done ? <CheckCircle2 size={10} /> : num}</span>
     {label}
  </div>
);

const InputCurrency = ({ label, value, onChange, type = "number" }: any) => (
  <div>
    <label className="text-sm text-slate-600 dark:text-slate-300 block mb-2">{label}</label>
    <div className="relative">
      {type === "number" && <span className="absolute left-3 top-2.5 text-slate-400 dark:text-slate-500">€</span>}
      <input 
        type={type} 
        className={`w-full bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg py-2 ${type === "number" ? 'pl-8 pr-4' : 'px-4'} text-slate-900 dark:text-white focus:ring-1 focus:ring-emerald-500 outline-none transition-colors`}
        value={value}
        onChange={(e) => onChange(type === "number" ? Number(e.target.value) : e.target.value)}
      />
    </div>
  </div>
);

export default ConfigurationModal;