"use client";

import React from 'react';
import { useFinance } from '@context/FinanceContext';
import { formatCurrency, formatDate } from '@/services/financeService';
import { CalendarClock } from 'lucide-react';
import { useTranslation } from 'react-i18next';

const CashFlow = () => {
   const { transactions } = useFinance();
   const { t, i18n } = useTranslation();

   return (
      <div className="space-y-6">
         <div className="bg-emerald-900/20 border border-emerald-500/30 p-4 rounded-xl flex items-start gap-3">
            <CalendarClock className="text-emerald-500 shrink-0 mt-1" />
            <div>
               <h3 className="font-bold text-emerald-400">{t('cashflow.title')}</h3>
               <p className="text-sm text-slate-300 mt-1 leading-relaxed">
                  {t('cashflow.description')}
               </p>
            </div>
         </div>

         <div>
            <h2 className="text-lg font-semibold mb-4">{t('cashflow.movements')}</h2>
            <div className="relative border-l border-slate-800 ml-3 space-y-6">
               {transactions.map((tx) => (
                  <div key={tx.id} className="ml-6 relative">
                     <div className={`absolute -left-[31px] top-1 h-4 w-4 rounded-full border-2 ${tx.type === 'INCOME' ? 'bg-emerald-500 border-emerald-900' : 'bg-red-500 border-red-900'}`}></div>
                     <div className="bg-slate-900 p-4 rounded-xl border border-slate-800 flex justify-between items-center">
                        <div>
                           <p className="text-xs text-slate-500 uppercase tracking-wider font-semibold mb-0.5">{formatDate(tx.date)}</p>
                           <h4 className="font-medium text-slate-200">{tx.description}</h4>
                           <span className="text-[10px] bg-slate-800 px-2 py-0.5 rounded text-slate-400 border border-slate-700 mt-1 inline-block">{tx.category}</span>
                        </div>
                        <div className={`text-lg font-bold ${tx.type === 'INCOME' ? 'text-emerald-400' : 'text-slate-200'}`}>
                           {tx.type === 'INCOME' ? '+' : '-'} {formatCurrency(tx.amount, i18n.language)}
                        </div>
                     </div>
                  </div>
               ))}
            </div>
         </div>
      </div>
   );
};

export default CashFlow;