import { useMemo } from 'react';
import { AppConfiguration, FinancialState, StrategyStep } from '../types';
import { useFinance } from '../context/FinanceContext';
import { getMonthlyStrategyTasks } from '../services/financeService';
import { useTranslation } from 'react-i18next';

export const useStrategy = (config: AppConfiguration, financials: FinancialState) => {
  const { viewMonth } = useFinance();
  const { t } = useTranslation();
  
  const strategySteps: StrategyStep[] = useMemo(() => {
    // We use the same central service function but map it to UI StrategySteps if extra info needed
    // The service returns StrategyTask[], we map to StrategyStep[] which has a slightly different shape for the UI checklist
    const tasks = getMonthlyStrategyTasks(financials, config, viewMonth);
    
    // In V2.8, getMonthlyStrategyTasks already does the heavy lifting.
    // We just map it back to the StrategyStep interface for the UI component.
    return tasks.map(task => {
        let description = '';
        let actionRequired = undefined;

        switch(task.step) {
            case 1: 
                description = t('strategy.step_1_desc');
                if (task.actionType === 'CHECK' && !task.isCompleted) actionRequired = t('strategy.step_1_action');
                break;
            case 2:
                description = t('strategy.step_2_desc');
                if (!task.isCompleted) actionRequired = t('strategy.step_2_action');
                break;
            case 3:
                description = t('strategy.step_3_desc');
                break;
            case 4:
                description = t('strategy.step_4_desc');
                break;
            case 5:
                description = t('strategy.step_5_desc');
                if (task.targetAmount && task.targetAmount > 0 && !task.isCompleted) actionRequired = t('strategy.step_5_action');
                else if (task.targetAmount === 0) description = t('strategy.step_5_empty');
                break;
        }

        return {
            id: task.step, // UI expects number ID for steps 1-5
            label: task.label, // Label is already localized in financeService if generated dynamically
            description,
            status: task.isCompleted ? 'COMPLETED' : 'PENDING',
            targetAmount: task.targetAmount || 0,
            currentAmount: 0, // Not tracked granularly in this version
            actionRequired
        };
    });
  }, [config, financials, viewMonth, t]);

  return { strategySteps };
};