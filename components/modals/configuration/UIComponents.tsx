import React from 'react';
import { CheckCircle2 } from 'lucide-react';

export const InfoBox = ({children}: {children: React.ReactNode}) => (
    <div className="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 p-3 rounded-lg flex gap-3 text-sm text-blue-800 dark:text-blue-300 mb-2">
        <div className="mt-0.5"><CheckCircle2 size={16} /></div>
        <p className="leading-snug">{children}</p>
    </div>
);

export const StepIndicator = ({ num, label, active, done }: any) => (
  <div className={`flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold transition-colors ${active ? 'bg-emerald-500 text-white' : done ? 'bg-emerald-500/20 text-emerald-600 dark:text-emerald-400' : 'bg-slate-200 dark:bg-slate-800 text-slate-500'}`}>
     <span className="w-4 h-4 rounded-full bg-black/20 flex items-center justify-center text-[9px]">{done ? <CheckCircle2 size={10} /> : num}</span>
     {label}
  </div>
);

export const InputCurrency = ({ label, value, onChange, type = "number" }: any) => (
  <div>
    <label className="text-sm font-medium text-slate-600 dark:text-slate-300 block mb-2">{label}</label>
    <div className="relative">
      {type === "number" && <span className="absolute left-3 top-2.5 text-slate-400 dark:text-slate-500">€</span>}
      <input 
        type={type} 
        className={`w-full bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg py-2 ${type === "number" ? 'pl-8 pr-4' : 'px-4'} text-slate-900 dark:text-white focus:ring-1 focus:ring-emerald-500 outline-none transition-colors font-medium`}
        value={value}
        onChange={(e) => onChange(type === "number" ? Number(e.target.value) : e.target.value)}
      />
    </div>
  </div>
);