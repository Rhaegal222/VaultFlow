import React from 'react';
import { useFinance } from '../../../context/FinanceContext';
import { useStrategy } from '../../../hooks/useStrategy';
import { CheckCircle2, Circle, ArrowRight } from 'lucide-react';
import Card from '../../ui/Card';
import { useTranslation } from 'react-i18next';

const StrategyChecklist = () => {
  const { configuration, financials, viewMonth, toggleTask } = useFinance();
  const { strategySteps } = useStrategy(configuration, financials);
  const { t, i18n } = useTranslation();

  // Calculate Progress
  const completed = strategySteps.filter(s => s.status === 'COMPLETED').length;
  const progress = (completed / strategySteps.length) * 100;
  
  // Safe month name access
  const monthNames = ["Gennaio", "Febbraio", "Marzo", "Aprile", "Maggio", "Giugno", "Luglio", "Agosto", "Settembre", "Ottobre", "Novembre", "Dicembre"];
  const localizedMonthName = (t('common.month_names', { returnObjects: true }) as string[])?.[viewMonth] || monthNames[viewMonth];

  // Helper to call toggle with the correct key prefix
  const handleToggle = (stepId: number) => {
      // Step ID is 1-5. Task ID in service is "Month_STEP_X".
      const taskId = `${viewMonth}_STEP_${stepId}`;
      toggleTask(taskId);
  };

  return (
    <Card className="flex flex-col h-full">
      <div className="flex justify-between items-center mb-6">
        <div>
           <h3 className="font-bold text-lg text-slate-800 dark:text-white">{t('dashboard.strategy_title')}</h3>
           <p className="text-sm text-slate-500">Protocollo {localizedMonthName} {configuration.currentYear}</p>
        </div>
        <div className="text-right">
            <span className="text-2xl font-bold text-emerald-500">{Math.round(progress)}%</span>
        </div>
      </div>

      <div className="space-y-4 flex-1">
        {strategySteps.map((step) => (
          <div 
            key={step.id} 
            onClick={() => handleToggle(step.id)}
            className={`relative pl-8 border-l-2 transition-all cursor-pointer group ${step.status === 'COMPLETED' ? 'border-emerald-500 opacity-60' : 'border-slate-200 dark:border-slate-800 hover:border-emerald-500/50'}`}
          >
            <div className={`absolute -left-[9px] top-0 w-4 h-4 rounded-full border-2 transition-colors ${step.status === 'COMPLETED' ? 'bg-emerald-500 border-emerald-500' : 'bg-slate-50 dark:bg-slate-900 border-slate-300 dark:border-slate-600 group-hover:border-emerald-400'}`}></div>
            
            <div className="flex justify-between items-start">
               <div>
                  <h4 className={`font-bold text-sm ${step.status === 'COMPLETED' ? 'text-slate-500 line-through' : 'text-slate-800 dark:text-slate-200'}`}>{step.label}</h4>
                  <p className="text-xs text-slate-500 mt-0.5">{step.description}</p>
                  {step.actionRequired && step.status !== 'COMPLETED' && (
                      <span className="inline-flex items-center gap-1 text-[10px] font-bold text-orange-500 mt-1 uppercase tracking-wide">
                          <ArrowRight size={10} /> {step.actionRequired}
                      </span>
                  )}
               </div>
               <div className="text-right">
                  <span className="font-mono text-sm font-bold text-slate-700 dark:text-slate-300">
                    {new Intl.NumberFormat(i18n.language === 'en' ? 'en-US' : 'it-IT', { style: 'currency', currency: 'EUR' }).format(step.targetAmount)}
                  </span>
               </div>
            </div>
          </div>
        ))}
      </div>
    </Card>
  );
};

export default StrategyChecklist;