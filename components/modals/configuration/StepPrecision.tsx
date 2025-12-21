import React, { useState } from 'react';
import { PiggyBank, ListPlus, Plus, ChevronDown, ChevronRight, Trash2, Car } from 'lucide-react';
import { SinkingFund, UserProfile, SubscriptionItem, Frequency, FundSubItem } from '../../../types';
import { RecurrenceInput } from './RecurrenceInput';
import { InputCurrency } from './UIComponents';
import { formatCurrency, normalizeToMonthly } from '../../../services/financeService';
import { useTranslation } from 'react-i18next';

interface StepPrecisionProps {
  funds: SinkingFund[];
  fundBalances: Record<string, number>;
  profile: UserProfile;
  onUpdateFunds: (funds: SinkingFund[]) => void;
  onUpdateFundBalances: (balances: Record<string, number>) => void;
  onUpdateProfile: (profile: UserProfile) => void;
}

export const StepPrecision: React.FC<StepPrecisionProps> = ({ 
    funds, fundBalances, profile, onUpdateFunds, onUpdateFundBalances, onUpdateProfile 
}) => {
  const [expandedFundId, setExpandedFundId] = useState<string | null>(null);
  const { t, i18n } = useTranslation();

  // --- Funds Logic ---
  const addFund = () => {
      const newFund: SinkingFund = {
          id: crypto.randomUUID(),
          name: t('defaults.new_fund'),
          items: [{id: crypto.randomUUID(), label: t('defaults.new_item'), monthlyAllocation: 0, nominalAmount: 0, frequency: 'MONTHLY', isEssential: true}],
          targetAmount: 0,
          currentBalance: 0
      };
      onUpdateFunds([...funds, newFund]);
      onUpdateFundBalances({...fundBalances, [newFund.id]: 0});
      setExpandedFundId(newFund.id);
  };

  const addCarFundTemplate = () => {
      const newFund: SinkingFund = {
          id: crypto.randomUUID(),
          name: 'Anticipo Nuova Auto',
          items: [{id: crypto.randomUUID(), label: 'Accantonamento Mensile', monthlyAllocation: 400, nominalAmount: 400, frequency: 'MONTHLY', isEssential: true}],
          targetAmount: 22000,
          currentBalance: 0
      };
      onUpdateFunds([...funds, newFund]);
      onUpdateFundBalances({...fundBalances, [newFund.id]: 0});
      setExpandedFundId(newFund.id);
  };

  const removeFund = (id: string) => {
      onUpdateFunds(funds.filter(f => f.id !== id));
      const newBals = { ...fundBalances };
      delete newBals[id];
      onUpdateFundBalances(newBals);
  };

  const addFundItem = (fundId: string) => {
      onUpdateFunds(funds.map(f => {
          if (f.id === fundId) {
              return {
                  ...f,
                  items: [...f.items, {id: crypto.randomUUID(), label: t('defaults.new_item'), monthlyAllocation: 0, nominalAmount: 0, frequency: 'MONTHLY', isEssential: true}]
              };
          }
          return f;
      }));
  };

  const removeFundItem = (fundId: string, itemId: string) => {
      onUpdateFunds(funds.map(f => {
          if (f.id === fundId) {
              return { ...f, items: f.items.filter(i => i.id !== itemId) };
          }
          return f;
      }));
  };

  const updateFundItemRecurrence = (fundId: string, itemId: string, updates: { amount?: number; frequency?: Frequency }) => {
      onUpdateFunds(funds.map(f => {
          if (f.id === fundId) {
              const newItems = f.items.map(i => {
                  if (i.id === itemId) {
                      const newAmount = updates.amount !== undefined ? updates.amount : i.nominalAmount;
                      const newFreq = updates.frequency !== undefined ? updates.frequency : i.frequency;
                      return { 
                          ...i, 
                          nominalAmount: newAmount,
                          frequency: newFreq,
                          monthlyAllocation: normalizeToMonthly(newAmount, newFreq)
                      };
                  }
                  return i;
              });
              return { ...f, items: newItems };
          }
          return f;
      }));
  };

  const updateFundName = (id: string, name: string) => {
      onUpdateFunds(funds.map(f => f.id === id ? { ...f, name } : f));
  };

  const updateFundItemLabel = (fundId: string, itemId: string, label: string) => {
      onUpdateFunds(funds.map(f => {
          if (f.id === fundId) {
             return { ...f, items: f.items.map(i => i.id === itemId ? {...i, label} : i) };
          }
          return f;
      }));
  };

  // --- Subscriptions Logic ---
  const addSubscription = () => {
      const newSub: SubscriptionItem = {
          id: crypto.randomUUID(),
          name: t('defaults.new_service'),
          cost: 0,
          isShared: false,
          frequency: 'MONTHLY'
      };
      const currentSubs = profile.lifestyle.subscriptions || [];
      onUpdateProfile({
          ...profile,
          lifestyle: { ...profile.lifestyle, subscriptions: [...currentSubs, newSub] }
      });
  };

  const removeSubscription = (id: string) => {
      onUpdateProfile({
          ...profile,
          lifestyle: { 
              ...profile.lifestyle, 
              subscriptions: profile.lifestyle.subscriptions.filter(s => s.id !== id) 
          }
      });
  };

  const updateSubscriptionRecurrence = (id: string, updates: { amount?: number; frequency?: Frequency }) => {
      onUpdateProfile({
          ...profile,
          lifestyle: {
              ...profile.lifestyle,
              subscriptions: profile.lifestyle.subscriptions.map(s => {
                  if (s.id === id) {
                      return {
                          ...s,
                          cost: updates.amount !== undefined ? updates.amount : s.cost,
                          frequency: updates.frequency !== undefined ? updates.frequency : s.frequency
                      };
                  }
                  return s;
              })
          }
      });
  };

  const updateSubscriptionName = (id: string, name: string) => {
      onUpdateProfile({
          ...profile,
          lifestyle: {
              ...profile.lifestyle,
              subscriptions: profile.lifestyle.subscriptions.map(s => s.id === id ? {...s, name} : s)
          }
      });
  };

  return (
    <div className="space-y-6 animate-in slide-in-from-right-4 fade-in duration-300">
                
        {/* ITEMIZED SINKING FUNDS */}
        <div className="bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
           <div className="flex justify-between items-center mb-4">
               <h3 className="text-lg font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2">
                   <PiggyBank size={20} className="text-orange-500"/> {t('config.precision.funds_title')}
               </h3>
               <div className="flex gap-2">
                   <button onClick={addCarFundTemplate} className="text-xs bg-emerald-50 dark:bg-emerald-900/20 hover:bg-emerald-100 text-emerald-600 dark:text-emerald-400 px-3 py-1.5 rounded-lg flex items-center gap-1 transition-colors font-medium border border-emerald-200 dark:border-emerald-800/50">
                       <Car size={14}/> {t('config.precision.car_template')}
                   </button>
                   <button onClick={addFund} className="text-xs bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-600 dark:text-slate-300 px-3 py-1.5 rounded-lg flex items-center gap-1 transition-colors font-medium">
                       <Plus size={14}/> {t('config.precision.add_fund')}
                   </button>
               </div>
           </div>

           <div className="space-y-4">
               {funds.map(fund => {
                   const totalAlloc = fund.items?.reduce((acc, item) => acc + (item.monthlyAllocation || 0), 0) || 0;
                   const isExpanded = expandedFundId === fund.id;

                   return (
                       <div key={fund.id} className={`rounded-xl border transition-all duration-300 ${isExpanded ? 'bg-slate-50 dark:bg-slate-950/50 border-emerald-500/30 ring-1 ring-emerald-500/30' : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 hover:border-slate-300 dark:hover:border-slate-700'}`}>
                           
                           {/* Fund Header */}
                           <div className="p-4 flex items-center gap-3 cursor-pointer" onClick={() => setExpandedFundId(isExpanded ? null : fund.id)}>
                               <button className="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors">
                                   {isExpanded ? <ChevronDown size={18} /> : <ChevronRight size={18} />}
                               </button>
                               <div className="flex-1">
                                   <input 
                                      value={fund.name} 
                                      onClick={(e) => e.stopPropagation()}
                                      onChange={e => updateFundName(fund.id, e.target.value)}
                                      className="bg-transparent font-bold text-slate-800 dark:text-white outline-none placeholder-slate-500 w-full"
                                      placeholder="Nome Fondo (es. Auto)"
                                   />
                               </div>
                               <div className="text-right">
                                   <p className="text-[10px] text-slate-400 uppercase font-bold tracking-wider">{t('config.precision.month_total')}</p>
                                   <p className="text-emerald-600 dark:text-emerald-400 font-mono font-bold">{formatCurrency(totalAlloc, i18n.language)}</p>
                               </div>
                               <button onClick={(e) => { e.stopPropagation(); removeFund(fund.id); }} className="text-slate-400 hover:text-rose-500 ml-2 transition-colors">
                                   <Trash2 size={16} />
                                </button>
                           </div>

                           {/* Expanded Sub-items */}
                           {isExpanded && (
                               <div className="px-4 pb-4 border-t border-slate-200 dark:border-slate-800 mt-2 pt-2 animate-in fade-in slide-in-from-top-2">
                                   <div className="space-y-4 mb-3">
                                       {fund.items?.map(item => (
                                           <div key={item.id} className="flex gap-2 items-start group">
                                               <input 
                                                  value={item.label}
                                                  onChange={(e) => updateFundItemLabel(fund.id, item.id, e.target.value)}
                                                  className="flex-1 bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-sm focus:border-emerald-500 transition-colors"
                                                  placeholder="Voce (es. Bollo)"
                                               />
                                                {/* UNIVERSAL RECURRENCE INPUT */}
                                               <RecurrenceInput 
                                                   amount={item.nominalAmount}
                                                   frequency={item.frequency}
                                                   onChange={(updates) => updateFundItemRecurrence(fund.id, item.id, updates)}
                                               />
                                               {/* Delete button: mt-2 to align with input height (approx 40px height) */}
                                               <button onClick={() => removeFundItem(fund.id, item.id)} className="text-slate-300 hover:text-rose-500 transition-colors mt-2">
                                                   <Trash2 size={14} />
                                               </button>
                                           </div>
                                       ))}
                                   </div>
                                   <button onClick={() => addFundItem(fund.id)} className="text-xs text-emerald-500 hover:text-emerald-400 flex items-center gap-1 font-bold uppercase tracking-wider">
                                       <Plus size={12} /> {t('config.precision.add_item')}
                                   </button>
                                    
                                   {/* Current Balance Input */}
                                   <div className="mt-4 pt-3 border-t border-dashed border-slate-300 dark:border-slate-700 flex justify-end">
                                       <div className="flex items-center gap-2">
                                            <label className="text-[10px] uppercase font-bold text-slate-500">{t('config.precision.current_balance')}</label>
                                            <input 
                                                type="number"
                                                value={fundBalances[fund.id] || 0} 
                                                onChange={e => onUpdateFundBalances({...fundBalances, [fund.id]: Number(e.target.value)})}
                                                className="w-24 bg-transparent border-b border-slate-300 dark:border-slate-700 focus:border-emerald-500 outline-none text-sm font-mono text-right"
                                            />
                                       </div>
                                   </div>
                               </div>
                           )}
                       </div>
                   );
               })}
           </div>
        </div>

        {/* ITEMIZED LIFESTYLE & SUBSCRIPTIONS */}
        <div className="bg-white dark:bg-slate-900 p-6 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div className="flex justify-between items-center mb-4">
                <h3 className="text-lg font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2">
                    <ListPlus size={20} className="text-blue-500"/> {t('config.precision.subs_title')}
                </h3>
                <button onClick={addSubscription} className="text-xs bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-600 dark:text-slate-300 px-3 py-1.5 rounded-lg flex items-center gap-1 transition-colors font-medium">
                    <Plus size={14}/> {t('config.precision.add_sub')}
                </button>
            </div>

            <div className="space-y-4 mb-6">
                {profile.lifestyle.subscriptions?.map(sub => (
                    <div key={sub.id} className="flex gap-3 items-start group">
                        <input 
                            value={sub.name}
                            onChange={(e) => updateSubscriptionName(sub.id, e.target.value)}
                            className="flex-1 bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-sm focus:border-blue-500 transition-colors"
                            placeholder="Nome Servizio (es. Spotify)"
                        />
                        
                        {/* UNIVERSAL RECURRENCE INPUT */}
                        <RecurrenceInput 
                            amount={sub.cost}
                            frequency={sub.frequency}
                            onChange={(updates) => updateSubscriptionRecurrence(sub.id, updates)}
                        />

                        {/* Delete button: mt-2 to align with input height */}
                        <button onClick={() => removeSubscription(sub.id)} className="p-2 text-slate-300 hover:text-rose-500 transition-colors mt-0.5">
                            <Trash2 size={16} />
                        </button>
                    </div>
                ))}
                 {(!profile.lifestyle.subscriptions || profile.lifestyle.subscriptions.length === 0) && (
                    <p className="text-sm text-slate-400 italic">Nessun costo fisso inserito.</p>
                )}
            </div>
            
            <div className="pt-4 border-t border-slate-200 dark:border-slate-800">
                <InputCurrency 
                    label={t('config.precision.daily_budget')}
                    value={profile.lifestyle.dailyBudget} 
                    onChange={(v: number) => onUpdateProfile({...profile, lifestyle: {...profile.lifestyle, dailyBudget: v}})} 
                />
                <p className="text-xs text-slate-500 mt-1">
                     {t('config.precision.variable_monthly_est')}: <span className="font-mono font-bold text-slate-700 dark:text-slate-300">{formatCurrency(profile.lifestyle.dailyBudget * 30, i18n.language)}</span> (stima su 30gg)
                </p>
            </div>
        </div>
    </div>
  );
};