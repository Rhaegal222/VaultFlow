import React from 'react';
import { Plus, Trash2, Calculator } from 'lucide-react';
import { IncomeSource } from '../../../types';
import { InfoBox } from './UIComponents';
import { formatCurrency } from '../../../services/financeService';
import { useTranslation } from 'react-i18next';

interface StepIncomeProps {
  income: IncomeSource[];
  onUpdateIncome: (income: IncomeSource[]) => void;
}

export const StepIncome: React.FC<StepIncomeProps> = ({ income, onUpdateIncome }) => {
  const { t, i18n } = useTranslation();
  
  const addIncome = () => {
      const newInc: IncomeSource = {
          id: crypto.randomUUID(),
          label: t('defaults.new_income'),
          expectedAmount: 0,
          frequency: 'MONTHLY',
          isStandard: true,
          isReceived: false,
          arrivalConfig: { type: 'date_range', dayStart: 1 }
      };
      onUpdateIncome([...income, newInc]);
  };

  const removeIncome = (id: string) => {
      onUpdateIncome(income.filter(i => i.id !== id));
  };

  const updateIncome = (id: string, updates: Partial<IncomeSource>) => {
      onUpdateIncome(income.map(i => i.id === id ? { ...i, ...updates } : i));
  };

  return (
     <div className="space-y-6 animate-in slide-in-from-right-4 fade-in duration-300">
        <div className="flex justify-between items-center">
           <h3 className="text-lg font-bold text-slate-800 dark:text-slate-200">{t('config.income.title')}</h3>
           <button onClick={addIncome} className="text-xs bg-emerald-600 hover:bg-emerald-500 text-white px-3 py-1.5 rounded-lg flex items-center gap-1">
               <Plus size={14}/> {t('config.income.add')}
           </button>
       </div>

       <InfoBox>
          {t('config.income.info')}
       </InfoBox>

       {income.length === 0 && (
           <div className="text-center py-8 text-slate-400 italic bg-white dark:bg-slate-900 rounded-xl border border-dashed border-slate-300 dark:border-slate-800">
               {t('config.income.empty')}
           </div>
       )}

       <div className="grid grid-cols-1 gap-4">
          {localIncomeMap(income).map(inc => (
              <div key={inc.id} className="bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 flex flex-col md:flex-row gap-4 items-start shadow-sm">
                  
                  <div className="flex-1 w-full">
                      <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 block">{t('config.income.desc_label')}</label>
                      <input 
                        value={inc.label} 
                        onChange={e => updateIncome(inc.id, { label: e.target.value })}
                        className="w-full bg-slate-100 dark:bg-slate-950 border border-slate-300 dark:border-slate-800 rounded-lg px-3 py-2 text-sm"
                        placeholder="es. Stipendio"
                      />
                      
                      {/* Date Range Inputs */}
                      <div className="flex gap-2 mt-2">
                          <div className="flex items-center gap-1">
                              <span className="text-[10px] text-slate-500 uppercase font-bold">{t('config.income.from')}</span>
                              <input 
                                type="number" min="1" max="31"
                                value={inc.arrivalConfig?.dayStart || 1}
                                onChange={e => updateIncome(inc.id, { arrivalConfig: { ...inc.arrivalConfig!, dayStart: Number(e.target.value) } })}
                                className="w-12 text-xs p-1 bg-slate-50 dark:bg-slate-950 border rounded text-center"
                              />
                          </div>
                          <div className="flex items-center gap-1">
                              <span className="text-[10px] text-slate-500 uppercase font-bold">{t('config.income.to')}</span>
                              <input 
                                type="number" min="1" max="31"
                                value={inc.arrivalConfig?.dayEnd || ''}
                                placeholder="-"
                                onChange={e => updateIncome(inc.id, { arrivalConfig: { ...inc.arrivalConfig!, dayEnd: Number(e.target.value) || undefined } })}
                                className="w-12 text-xs p-1 bg-slate-50 dark:bg-slate-950 border rounded text-center"
                              />
                          </div>
                      </div>
                  </div>

                  {/* Amount Input with Calculation Logic */}
                  <div className="w-full md:w-48">
                      <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 flex justify-between">
                          <span>{t('config.income.amount_label')}</span>
                          <span className="text-emerald-500 font-mono">{formatCurrency(inc.expectedAmount, i18n.language)}/m</span>
                      </label>
                      <div className="flex">
                          <input 
                            type="number"
                            placeholder="0"
                            value={inc.expectedAmount} 
                            onChange={e => updateIncome(inc.id, { expectedAmount: Number(e.target.value) })}
                            className="w-full bg-slate-100 dark:bg-slate-950 border border-r-0 border-slate-300 dark:border-slate-800 rounded-l-lg px-3 py-2 text-sm font-mono text-right"
                          />
                          <button 
                            title="Dividi per 12 (Da Annuale a Mensile)"
                            onClick={() => updateIncome(inc.id, { expectedAmount: parseFloat((inc.expectedAmount / 12).toFixed(2)) })}
                            className="bg-slate-200 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 px-3 rounded-r-lg text-slate-500 hover:text-emerald-500"
                          >
                              <Calculator size={14} />
                          </button>
                      </div>
                  </div>

                  {/* Delete Button - Aligned with Input Top (Label height ~15px + margin ~4px + button padding fix) */}
                  <div className="mt-[26px]">
                        <button onClick={() => removeIncome(inc.id)} className="text-slate-400 hover:text-rose-500 transition-colors">
                            <Trash2 size={18} />
                        </button>
                  </div>
              </div>
          ))}
       </div>
     </div>
  );
};

// Helper to keep TS happy with mapping
const localIncomeMap = (data: IncomeSource[]) => data;