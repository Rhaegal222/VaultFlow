import React, { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { ChevronDown, ChevronRight, Target, Edit2, Trash2, Plus, ArrowRight } from 'lucide-react';
import { SinkingFund } from '../../../types';
import { formatCurrency } from '../../../services/financeService';
import { useNavigate } from 'react-router-dom';

interface FundCardProps {
  fund: SinkingFund;
  currentBalance: number;
  onEdit?: (fund: SinkingFund) => void;
  onDelete?: (fundId: string) => void;
  onAllocate?: (fund: SinkingFund, amount: number, monthStr: string) => void;
  readOnly?: boolean;
}

const FundCard: React.FC<FundCardProps> = ({ 
  fund, 
  currentBalance, 
  onEdit, 
  onDelete, 
  onAllocate,
  readOnly = false 
}) => {
  const { t, i18n } = useTranslation();
  const [expanded, setExpanded] = useState(false);
  const navigate = useNavigate();

  const totalAlloc = Math.round(fund.items.reduce((acc, i) => acc + (i.monthlyAllocation || 0), 0) * 100) / 100;
  
  // Allocation Logic
  const today = new Date();
  const currentRealMonthStr = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}`;
  
  // Determine next month to allocate
  let nextAllocMonthStr = '';
  let canAllocate = false;
  let allocLabel = t('funds.allocate_monthly');

  if (fund.lastAllocated) {
    const [year, month] = fund.lastAllocated.split('-').map(Number);
    let nextDate = new Date(year, month, 1); // This actually gives next month because month is 0-indexed in Date but 1-based in string? No.
    // parse "2025-01" -> year 2025, month 1. Date(2025, 1, 1) is Feb 1st (month is 0-11). So this is correct for NEXT month.
    
    // Check if next month is in future relative to today
    // We compare strings "YYYY-MM"
    const nextY = nextDate.getFullYear();
    const nextM = nextDate.getMonth() + 1;
    nextAllocMonthStr = `${nextY}-${String(nextM).padStart(2, '0')}`;
    
    // Allow if nextAlloc <= currentRealMonth
    if (nextAllocMonthStr <= currentRealMonthStr) {
      canAllocate = true;
      // Get month name
      const monthName = t('common.month_names')[nextDate.getMonth()];
      allocLabel = `${t('funds.allocate_monthly')} (${monthName} ${nextY})`;
    } else {
        canAllocate = false;
        allocLabel = t('funds.up_to_date');
    }
  } else {
    // First allocation - Start from current month or allow picking?
    // User said "arrears as missing allocations".
    // Let's default to creating a "history" starting from NOW if empty, OR January of current year?
    // Simplest: Allow allocating for Current Month immediately.
    nextAllocMonthStr = currentRealMonthStr;
    canAllocate = true;
    const monthName = t('common.month_names')[today.getMonth()];
    allocLabel = `${t('funds.allocate_monthly')} (${monthName})`;
  }

  const handleAllocate = () => {
     if (canAllocate && onAllocate) {
         onAllocate(fund, totalAlloc, nextAllocMonthStr);
     }
  };

  const handleCardClick = () => {
    if (readOnly) {
       navigate('/funds');
    } else {
       setExpanded(!expanded);
    }
  };

  return (
    <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden transition-all group">
       <div 
          className="p-4 flex items-center gap-4 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/50"
          onClick={handleCardClick}
       >
          <div className={`p-2 rounded-lg ${expanded || readOnly ? 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600' : 'bg-slate-100 dark:bg-slate-800 text-slate-500'}`}>
              {readOnly ? <ArrowRight size={20}/> : (expanded ? <ChevronDown size={20}/> : <ChevronRight size={20}/>)}
          </div>
          
          <div className="flex-1">
              <h4 className="font-bold text-slate-800 dark:text-white">{fund.name}</h4>
              <div className="flex items-center gap-2 text-xs text-slate-500">
                  <Target size={12} /> {t('funds.target')}: {formatCurrency(fund.targetAmount || 0, i18n.language)}
              </div>
          </div>

          <div className="text-right">
              <p className="text-xl font-bold font-mono text-slate-900 dark:text-white">{formatCurrency(currentBalance, i18n.language)}</p>
              <p className="text-xs text-emerald-500 font-bold">+{formatCurrency(totalAlloc, i18n.language)} / {t('funds.monthly')}</p>
          </div>
       </div>

       {expanded && !readOnly && (
           <div className="px-4 pb-4 bg-slate-50 dark:bg-slate-950/50 border-t border-slate-200 dark:border-slate-800">
               <div className="pt-3 space-y-2">
                   <p className="text-[10px] uppercase font-bold text-slate-400 tracking-wider">{t('funds.allocation')}</p>
                   {fund.items.length === 0 && (
                     <p className="text-sm text-slate-400 italic">{t('fundEditModal.no_items')}</p>
                   )}
                   {fund.items.map(item => {
                       const annualCost = Math.round(item.monthlyAllocation * 12 * 100) / 100;
                       return (
                        <div key={item.id} className="flex justify-between text-sm py-1">
                            <span className="text-slate-600 dark:text-slate-400 flex items-center gap-2">
                                <span className="w-1.5 h-1.5 rounded-full bg-slate-300 dark:bg-slate-700"></span>
                                {item.label}
                            </span>
                            <div className="flex gap-4 font-mono font-medium">
                                <span className="text-slate-800 dark:text-slate-200">{formatCurrency(item.monthlyAllocation, i18n.language)}<span className="text-[10px] text-slate-400 ml-1">/mese</span></span>
                                <span className="text-slate-500 dark:text-slate-400">{formatCurrency(annualCost, i18n.language)}<span className="text-[10px] text-slate-400 ml-1">/anno</span></span>
                            </div>
                        </div>
                       );
                   })}
               </div>
               
               {/* Allocate Monthly Button */}
               <div className="mt-3 pt-3 border-t border-slate-200 dark:border-slate-800">
                 <button
                   onClick={handleAllocate}
                   disabled={!canAllocate}
                   className="w-full py-3 bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 rounded-xl font-bold text-sm hover:bg-emerald-200 dark:hover:bg-emerald-900/50 transition-colors flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
                   title={!canAllocate ? t('funds.future_date_warning') : ''}
                 >
                   <Plus size={16} /> {allocLabel} (+{formatCurrency(totalAlloc, i18n.language)})
                 </button>
               </div>

               {/* Edit/Delete actions on expanded */}
               <div className="mt-3 flex gap-2">
                 <button
                   onClick={() => onEdit && onEdit(fund)}
                   className="flex-1 py-2 bg-blue-100 dark:bg-blue-900/30 text-blue-600 rounded-lg text-sm font-bold hover:bg-blue-200 dark:hover:bg-blue-900/50 transition-colors flex items-center justify-center gap-2"
                 >
                   <Edit2 size={14} /> {t('common.edit')}
                 </button>
                 <button
                   onClick={() => {
                     if (onDelete && confirm(t('fundEditModal.confirm_delete'))) {
                       onDelete(fund.id);
                     }
                   }}
                   className="py-2 px-4 bg-rose-100 dark:bg-rose-900/30 text-rose-600 rounded-lg text-sm font-bold hover:bg-rose-200 dark:hover:bg-rose-900/50 transition-colors"
                 >
                   <Trash2 size={14} />
                 </button>
               </div>
           </div>
       )}
    </div>
  );
};

export default FundCard;
