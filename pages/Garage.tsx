import React from 'react';
import { useFinance } from '../context/FinanceContext';
import { CAR_FUND } from '../constants';
import { formatCurrency, calculateMonthlyVehicleAccrual } from '../services/financeService';
import { Car, Wrench, PiggyBank, PlusCircle } from 'lucide-react';

const Garage = () => {
  const { financials, updateFinancials, configuration } = useFinance();

  // Dynamic values
  const monthlyAccrual = calculateMonthlyVehicleAccrual(configuration);

  const handleAddFunds = (amount: number, type: 'W168' | 'NEW') => {
    if (type === 'W168') {
      updateFinancials({ carFundBalance: financials.carFundBalance + amount });
    } else {
      updateFinancials({ newCarSavings: financials.newCarSavings + amount });
    }
  };

  return (
    <div className="space-y-6">
      
      {/* W168 Section */}
      <div className="bg-gradient-to-br from-slate-900 to-slate-800 border border-slate-700 rounded-2xl p-6 relative overflow-hidden shadow-lg">
        <div className="absolute top-0 right-0 p-4 opacity-5 pointer-events-none">
          <Car size={150} />
        </div>
        
        <div className="relative z-10">
          <div className="flex items-center gap-3 mb-6">
            <div className="p-3 bg-slate-700/50 rounded-xl border border-slate-600/50">
                <Wrench className="text-slate-300" />
            </div>
            <div>
                <h2 className="text-xl font-bold text-white">{configuration.profile.vehicle.modelName}</h2>
                <p className="text-slate-400 text-sm">Fondo Manutenzione & Costi Fissi</p>
            </div>
          </div>

          <div className="mb-6">
            <p className="text-4xl font-mono font-bold text-white tracking-tight">{formatCurrency(financials.carFundBalance)}</p>
            <div className="flex items-center gap-2 mt-3">
               <span className="text-sm font-bold text-emerald-400 bg-emerald-400/10 px-3 py-1 rounded-full border border-emerald-400/20">
                 + {formatCurrency(monthlyAccrual)} / mese
               </span>
            </div>
            
            {/* Detailed Breakdown Grid */}
            <div className="grid grid-cols-2 md:grid-cols-4 gap-3 mt-6 text-[10px] text-slate-500 font-mono">
               <div className="bg-slate-950/50 p-3 rounded-lg border border-slate-800">
                  <span className="block text-slate-400 font-bold mb-1">BOLLO</span>
                  {formatCurrency(configuration.profile.vehicle.costs.bollo)}
               </div>
               <div className="bg-slate-950/50 p-3 rounded-lg border border-slate-800">
                  <span className="block text-slate-400 font-bold mb-1">ASSICURAZIONE</span>
                  {formatCurrency(configuration.profile.vehicle.costs.insurance)}
               </div>
               <div className="bg-slate-950/50 p-3 rounded-lg border border-slate-800">
                  <span className="block text-slate-400 font-bold mb-1">REVISIONE</span>
                  {formatCurrency(configuration.profile.vehicle.costs.revision)}
               </div>
               <div className="bg-slate-950/50 p-3 rounded-lg border border-slate-800">
                  <span className="block text-orange-400 font-bold mb-1">IMPREVISTI</span>
                  {formatCurrency(configuration.profile.vehicle.costs.monthlyUnforeseen)}
               </div>
            </div>
          </div>

          <div className="flex gap-3 mt-8">
             <button onClick={() => handleAddFunds(monthlyAccrual, 'W168')} className="flex-1 bg-emerald-600 hover:bg-emerald-500 text-white py-3 rounded-lg text-sm font-bold transition-colors shadow-lg shadow-emerald-900/20">
                Accantona ({formatCurrency(monthlyAccrual)})
             </button>
             <button onClick={() => handleAddFunds(-50, 'W168')} className="px-6 bg-slate-800 hover:bg-rose-900/20 hover:text-rose-400 hover:border-rose-500/30 text-slate-300 border border-slate-700 rounded-lg text-sm font-medium transition-colors">
                - Spesa
             </button>
          </div>
        </div>
      </div>

      {/* New Car Savings */}
      <div className="bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
        <div className="flex justify-between items-start mb-4">
            <h2 className="text-lg font-semibold flex items-center gap-2 text-slate-800 dark:text-white">
                <PiggyBank className="text-orange-500"/> Obiettivo Nuova Auto
            </h2>
            <button onClick={() => handleAddFunds(100, 'NEW')} className="text-emerald-500 hover:text-emerald-400 transition-transform active:scale-90">
                <PlusCircle size={24} />
            </button>
        </div>
        
        <div className="w-full bg-slate-200 dark:bg-slate-800 rounded-full h-4 mb-2 overflow-hidden">
            <div 
                className="bg-gradient-to-r from-orange-500 to-amber-500 h-4 rounded-full transition-all duration-700 ease-out" 
                style={{ width: `${Math.min((financials.newCarSavings / configuration.profile.vehicle.savingTarget) * 100, 100)}%` }}
            ></div>
        </div>
        <div className="flex justify-between text-sm">
            <span className="text-slate-800 dark:text-white font-mono font-bold">{formatCurrency(financials.newCarSavings)}</span>
            <span className="text-slate-500 dark:text-slate-400">Target: {formatCurrency(configuration.profile.vehicle.savingTarget)}</span>
        </div>
      </div>

    </div>
  );
};

export default Garage;