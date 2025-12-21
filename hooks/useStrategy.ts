import { useMemo } from 'react';
import { AppConfiguration, FinancialState, AssetType, StrategyStep } from '../types';
import { useFinance } from '../context/FinanceContext';
import { getMonthlyStrategyTasks } from '../services/financeService';

export const useStrategy = (config: AppConfiguration, financials: FinancialState) => {
  const { viewMonth } = useFinance();
  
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
                description = 'Verifica accredito flussi di reddito.';
                if (task.actionType === 'CHECK' && !task.isCompleted) actionRequired = 'Verifica';
                break;
            case 2:
                description = 'Accantonamento quote fondi e obiettivi.';
                if (!task.isCompleted) actionRequired = 'Esegui bonifici';
                break;
            case 3:
                description = 'Copertura abbonamenti e budget spese.';
                break;
            case 4:
                description = 'Verifica consistenza portafoglio.';
                break;
            case 5:
                description = 'Eccedenza verso Investimenti/PAC.';
                if (task.targetAmount && task.targetAmount > 0 && !task.isCompleted) actionRequired = 'Bonifica eccedenza';
                else if (task.targetAmount === 0) description = 'Nessun surplus disponibile.';
                break;
        }

        return {
            id: task.step, // UI expects number ID for steps 1-5
            label: task.label,
            description,
            status: task.isCompleted ? 'COMPLETED' : 'PENDING',
            targetAmount: task.targetAmount || 0,
            currentAmount: 0, // Not tracked granularly in this version
            actionRequired
        };
    });
  }, [config, financials, viewMonth]);

  return { strategySteps };
};