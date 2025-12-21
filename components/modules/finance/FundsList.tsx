import React, { useState } from 'react';
import { useFinance } from '../../../context/FinanceContext';
import { ChevronDown, ChevronRight, Target, PlusCircle } from 'lucide-react';
import Card from '../../ui/Card';
import { useTranslation } from 'react-i18next';

const FundsList = () => {
  const { configuration, financials } = useFinance();
  const [expanded, setExpanded] = useState<string | null>(null);
  const { t, i18n } = useTranslation();

  const funds = configuration.sinkingFunds || [];

  return (
    <div className="space-y-4">
      {funds.map((fund) => {
        const totalAlloc = fund.items.reduce((acc, i) => acc + i.monthlyAllocation, 0);
        const currentBal = financials.fundBalances?.[fund.id] || fund.currentBalance || 0;
        const isExpanded = expanded === fund.id;

        return (
          <div key={fund.id} className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden transition-all">
             <div 
                className="p-4 flex items-center gap-4 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/50"
                onClick={() => setExpanded(isExpanded ? null : fund.id)}
             >
                <div className={`p-2 rounded-lg ${isExpanded ? 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600' : 'bg-slate-100 dark:bg-slate-800 text-slate-500'}`}>
                    {isExpanded ? <ChevronDown size={20}/> : <ChevronRight size={20}/>}
                </div>
                
                <div className="flex-1">
                    <h4 className="font-bold text-slate-800 dark:text-white">{fund.name}</h4>
                    <div className="flex items-center gap-2 text-xs text-slate-500">
                        <Target size={12} /> Target: {fund.targetAmount}€
                    </div>
                </div>

                <div className="text-right">
                    <p className="text-xl font-bold font-mono text-slate-900 dark:text-white">{currentBal}€</p>
                    <p className="text-xs text-emerald-500 font-bold">+{totalAlloc}€ / {t('garage.month')}</p>
                </div>
             </div>

             {isExpanded && (
                 <div className="px-4 pb-4 bg-slate-50 dark:bg-slate-950/50 border-t border-slate-200 dark:border-slate-800">
                     <div className="pt-3 space-y-2">
                         <p className="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Dettaglio Allocazione</p>
                         {fund.items.map(item => (
                             <div key={item.id} className="flex justify-between text-sm">
                                 <span className="text-slate-600 dark:text-slate-400 flex items-center gap-2">
                                     <span className="w-1.5 h-1.5 rounded-full bg-slate-300 dark:bg-slate-700"></span>
                                     {item.label}
                                 </span>
                                 <span className="font-mono font-medium text-slate-800 dark:text-slate-200">{item.monthlyAllocation}€</span>
                             </div>
                         ))}
                     </div>
                 </div>
             )}
          </div>
        );
      })}
    </div>
  );
};

export default FundsList;