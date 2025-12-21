import React from 'react';
import { formatCurrency, normalizeToMonthly } from '../../../services/financeService';
import { Frequency } from '../../../types';

interface RecurrenceInputProps {
  amount: number;
  frequency: Frequency;
  onChange: (updates: { amount?: number; frequency?: Frequency }) => void;
}

export const RecurrenceInput: React.FC<RecurrenceInputProps> = ({ amount, frequency, onChange }) => {
  const monthlyImpact = normalizeToMonthly(amount, frequency);
  const annualTotal = monthlyImpact * 12;

  // Logic: Show the *OTHER* value as the helper text.
  // If editing Annual, show Monthly impact.
  // If editing Monthly, show Annual total.
  const helperText = frequency === 'ANNUAL' || frequency === 'BIENNIAL' 
      ? `${formatCurrency(monthlyImpact)} / mese` 
      : `${formatCurrency(annualTotal)} / anno`;

  return (
    <div className="flex flex-col items-end gap-1">
        <div className="flex items-center gap-2">
            <div className="relative w-28">
                <span className="absolute left-2 top-2 text-slate-400 text-xs z-10">€</span>
                <input 
                    type="number"
                    value={amount}
                    onChange={(e) => onChange({ amount: Number(e.target.value) })}
                    className="w-full bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 rounded-lg pl-5 pr-2 py-2 text-sm font-mono text-right focus:border-emerald-500 transition-colors"
                />
            </div>
            <select 
                value={frequency}
                onChange={(e) => onChange({ frequency: e.target.value as Frequency })}
                className="bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-lg py-2 pl-2 pr-1 text-xs font-bold text-slate-600 dark:text-slate-300 focus:border-emerald-500 outline-none w-24"
            >
                <option value="MONTHLY">Mensile</option>
                <option value="QUARTERLY">Trimestrale</option>
                <option value="ANNUAL">Annuale</option>
                <option value="BIENNIAL">Biennale</option>
            </select>
        </div>
        <div className="text-[10px] font-mono font-bold text-blue-500 dark:text-blue-400 uppercase">
             {helperText}
        </div>
    </div>
  );
};