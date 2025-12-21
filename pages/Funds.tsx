import React from 'react';
import { useFinance } from '../context/FinanceContext';
import FundsList from '../components/modules/finance/FundsList';
import { PiggyBank, Plus } from 'lucide-react';
import { useTranslation } from 'react-i18next';

const Funds = () => {
  const { configuration, updateConfiguration } = useFinance();
  const { t } = useTranslation();

  const handleAddFund = () => {
      // Basic placeholder logic, ideally opens a modal or reusing configuration modal logic
      const newFund = {
          id: crypto.randomUUID(),
          name: 'Nuovo Obiettivo',
          items: [],
          currentBalance: 0,
          targetAmount: 1000
      };
      updateConfiguration({
          sinkingFunds: [...(configuration.sinkingFunds || []), newFund]
      });
  };

  return (
    <div className="space-y-6 animate-in fade-in duration-500">
      
      {/* Header */}
      <div className="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
          <div className="flex items-center gap-3">
              <div className="p-3 bg-blue-500/10 rounded-xl">
                  <PiggyBank className="text-blue-500" size={24}/>
              </div>
              <div>
                  <h2 className="text-xl font-bold text-slate-800 dark:text-white">{t('funds.title')}</h2>
                  <p className="text-slate-500 dark:text-slate-400 text-sm">{t('funds.subtitle')}</p>
              </div>
          </div>
          <button 
            onClick={handleAddFund}
            className="bg-slate-900 dark:bg-white text-white dark:text-slate-900 px-4 py-2 rounded-lg font-bold text-sm flex items-center gap-2 hover:opacity-90 transition-opacity"
          >
              <Plus size={16} /> {t('funds.add_fund')}
          </button>
      </div>

      {/* Main List */}
      <FundsList />

    </div>
  );
};

export default Funds;