import React, { useState } from 'react';
import { useFinance } from '../context/FinanceContext';
import { PiggyBank, Plus, ChevronDown, ChevronRight, Target, Trash2, Edit2 } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { SinkingFund } from '../types';
import FundEditModal from '../components/modals/FundEditModal';
import FundCard from '../components/modules/finance/FundCard';
import { formatCurrency } from '../services/financeService';

const Funds = () => {
  const { configuration, financials, updateConfiguration, updateFinancials } = useFinance();
  const { t, i18n } = useTranslation();
  
  // Modal State
  const [showModal, setShowModal] = useState(false);
  const [selectedFund, setSelectedFund] = useState<SinkingFund | null>(null);

  const funds = configuration.sinkingFunds || [];

  const handleOpenAddModal = () => {
    setSelectedFund(null);
    setShowModal(true);
  };

  const handleOpenEditModal = (fund: SinkingFund) => {
    setSelectedFund(fund);
    setShowModal(true);
  };

  const handleCloseModal = () => {
    setShowModal(false);
    setSelectedFund(null);
  };

  const handleSaveFund = (fund: SinkingFund) => {
    const existingIndex = funds.findIndex(f => f.id === fund.id);
    
    let updatedFunds: SinkingFund[];
    if (existingIndex >= 0) {
      // Update existing
      updatedFunds = funds.map(f => f.id === fund.id ? fund : f);
    } else {
      // Add new
      updatedFunds = [...funds, fund];
      // Initialize balance
      updateFinancials({ 
        fundBalances: { ...financials.fundBalances, [fund.id]: fund.currentBalance || 0 } 
      });
    }

    updateConfiguration({ sinkingFunds: updatedFunds });
  };

  const handleDeleteFund = (fundId: string) => {
    const updatedFunds = funds.filter(f => f.id !== fundId);
    updateConfiguration({ sinkingFunds: updatedFunds });
    
    // Remove balance
    const { [fundId]: removed, ...remainingBalances } = financials.fundBalances || {};
    updateFinancials({ fundBalances: remainingBalances });
  };

  const handleAllocateFund = (fund: SinkingFund, amount: number, monthStr: string) => {
    // 1. Update Balance
    const newBalance = Math.round(((financials.fundBalances[fund.id] || 0) + amount) * 100) / 100;
    updateFinancials({
        fundBalances: { ...financials.fundBalances, [fund.id]: newBalance }
    });

    // 2. Update Fund Metadata (lastAllocated)
    const updatedFunds = funds.map(f => f.id === fund.id ? { ...f, lastAllocated: monthStr } : f);
    updateConfiguration({ sinkingFunds: updatedFunds });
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
            onClick={handleOpenAddModal}
            className="bg-slate-900 dark:bg-white text-white dark:text-slate-900 px-4 py-2 rounded-lg font-bold text-sm flex items-center gap-2 hover:opacity-90 transition-opacity"
          >
              <Plus size={16} /> {t('funds.add_fund')}
          </button>
      </div>

      {/* Funds List */}
      <div className="space-y-4">
        {funds.map((fund) => (
            <FundCard 
                key={fund.id}
                fund={fund}
                currentBalance={financials.fundBalances?.[fund.id] || fund.currentBalance || 0}
                onEdit={handleOpenEditModal}
                onDelete={handleDeleteFund}
                onAllocate={handleAllocateFund}
            />
        ))}
        
        {/* Empty State */}
        {funds.length === 0 && (
          <div className="text-center py-12 bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 rounded-2xl">
              <PiggyBank className="mx-auto mb-4 text-slate-300 dark:text-slate-700" size={48} />
              <p className="text-slate-400">{t('funds.no_funds')}</p>
              <button 
                onClick={handleOpenAddModal}
                className="mt-4 text-blue-500 font-bold text-sm hover:text-blue-400"
              >
                + {t('funds.add_fund')}
              </button>
          </div>
        )}
      </div>

      {/* Fund Edit Modal */}
      <FundEditModal
        isOpen={showModal}
        fund={selectedFund}
        onClose={handleCloseModal}
        onSave={handleSaveFund}
        onDelete={handleDeleteFund}
      />
    </div>
  );
};

export default Funds;