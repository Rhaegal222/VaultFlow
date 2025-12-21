import React from 'react';
import { useTranslation } from 'react-i18next';
import { Settings, PlayCircle } from 'lucide-react';

const Strategy = () => {
  const { t } = useTranslation();
  
  // Static steps for now, matching translations
  const steps = [
      { id: 1, key: 'step_1', title: t('strategy.step_1'), desc: t('strategy.step_1_desc') },
      { id: 2, key: 'step_2', title: t('strategy.step_2'), desc: t('strategy.step_2_desc') },
      { id: 3, key: 'step_3', title: t('strategy.step_3'), desc: t('strategy.step_3_desc') },
      { id: 4, key: 'step_4', title: t('strategy.step_4'), desc: t('strategy.step_4_desc') },
      { id: 5, key: 'step_5', title: t('strategy.step_5'), desc: t('strategy.step_5_desc') },
  ];

  return (
    <div className="space-y-6 animate-in fade-in duration-500">
        <div className="flex justify-between items-center">
            <div>
                <h2 className="text-xl font-bold text-slate-800 dark:text-white">{t('sidebar.strategy')}</h2>
                <p className="text-slate-500 dark:text-slate-400 text-sm">{t('strategy.checklist_desc')}</p>
            </div>
            <button className="bg-slate-900 dark:bg-white text-white dark:text-slate-900 px-4 py-2 rounded-lg font-bold text-sm flex items-center gap-2">
                <PlayCircle size={16} /> Run Protocol
            </button>
        </div>

        <div className="grid gap-4">
            {steps.map(step => (
                <div key={step.id} className="bg-white dark:bg-slate-900 p-4 rounded-xl border border-slate-200 dark:border-slate-800 flex items-center gap-4 group hover:border-blue-500/50 transition-colors">
                    <div className="w-10 h-10 rounded-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center font-mono font-bold text-slate-500 group-hover:bg-blue-50 dark:group-hover:bg-blue-900/20 group-hover:text-blue-500 transition-colors">
                        {step.id}
                    </div>
                    <div className="flex-1">
                        <h4 className="font-bold text-slate-800 dark:text-white">{step.title}</h4>
                        <p className="text-sm text-slate-500">{step.desc}</p>
                    </div>
                    <button className="opacity-0 group-hover:opacity-100 p-2 text-slate-400 hover:text-blue-500 transition-all">
                        <Settings size={18} />
                    </button>
                </div>
            ))}
        </div>
    </div>
  );
};

export default Strategy;
