import React from 'react';
import { useFinance } from '../context/FinanceContext';
import { formatCurrency } from '../services/financeService';
import { PiggyBank, PlusCircle, Target, Wallet } from 'lucide-react';

const Garage = () => {
  const { financials, updateFinancials, configuration } = useFinance();
  const funds = configuration.sinkingFunds || [];
  const balances = financials.fundBalances || {};

  const handleUpdateFund = (id: string, amount: number) => {
    const current = balances[id] || 0;
    updateFinancials({ 
        fundBalances: {
            ...balances,
            [id]: current + amount
        }
    });
  };

  return (
    <div className="space-y-6">
      
      {/* Header */}
      <div className="flex items-center gap-3">
          <div className="p-3 bg-orange-500/10 rounded-xl">
              <PiggyBank className="text-orange-500" size={24}/>
          </div>
          <div>
              <h2 className="text-xl font-bold text-white">Fondi & Obiettivi</h2>
              <p className="text-slate-400 text-sm">Gestione accantonamenti e sinking funds</p>
          </div>
      </div>

      {/* Grid */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        {funds.map((fund) => {
            const balance = balances[fund.id] || 0;
            const progress = fund.targetAmount ? (balance / fund.targetAmount) * 100 : 0;
            const totalMonthlyAllocation = fund.items 
                ? fund.items.reduce((sum, item) => sum + item.monthlyAllocation, 0) 
                : 0;
            
            return (
                <div key={fund.id} className="bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-sm hover:border-slate-700 transition-colors relative overflow-hidden group">
                    <div className="flex justify-between items-start mb-4">
                        <h3 className="text-lg font-bold text-white">{fund.name}</h3>
                        {fund.targetAmount && (
                            <div className="text-[10px] font-bold bg-slate-800 px-2 py-1 rounded text-slate-400 flex items-center gap-1">
                                <Target size={12} /> Target: {formatCurrency(fund.targetAmount)}
                            </div>
                        )}
                    </div>

                    <div className="mb-6">
                         <p className="text-3xl font-mono font-bold text-white tracking-tight">{formatCurrency(balance)}</p>
                         <p className="text-xs text-emerald-500 font-bold mt-1 flex items-center gap-1">
                            <PlusCircle size={12} /> {formatCurrency(totalMonthlyAllocation)} / mese
                         </p>
                    </div>

                    {fund.targetAmount && (
                        <div className="w-full bg-slate-800 rounded-full h-2 mb-6 overflow-hidden">
                            <div 
                                className="bg-gradient-to-r from-orange-500 to-amber-500 h-2 rounded-full transition-all duration-700 ease-out" 
                                style={{ width: `${Math.min(progress, 100)}%` }}
                            ></div>
                        </div>
                    )}

                    <div className="flex gap-2">
                        <button 
                            onClick={() => handleUpdateFund(fund.id, totalMonthlyAllocation)}
                            className="flex-1 bg-emerald-600/20 hover:bg-emerald-600/30 text-emerald-400 py-2 rounded-lg text-xs font-bold transition-colors border border-emerald-600/20"
                        >
                            + {formatCurrency(totalMonthlyAllocation)}
                        </button>
                        <button 
                            onClick={() => handleUpdateFund(fund.id, -50)} // Simple placeholder decrement, could be a modal
                            className="px-4 bg-slate-800 hover:bg-rose-900/20 hover:text-rose-400 hover:border-rose-500/30 text-slate-400 border border-slate-700 rounded-lg text-xs font-bold transition-colors"
                        >
                            - Spesa
                        </button>
                    </div>
                </div>
            );
        })}
        
        {funds.length === 0 && (
            <div className="col-span-full py-12 text-center text-slate-500 bg-slate-900/50 rounded-2xl border border-dashed border-slate-800">
                <Wallet size={48} className="mx-auto mb-4 opacity-50"/>
                <p>Nessun fondo configurato.</p>
                <p className="text-sm">Vai in Configurazione per aggiungere obiettivi.</p>
            </div>
        )}
      </div>

    </div>
  );
};

export default Garage;