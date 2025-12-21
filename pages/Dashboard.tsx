import React from 'react';
import StrategyChecklist from '../components/modules/strategy/StrategyChecklist';
import FundsList from '../components/modules/finance/FundsList';
import { useFinance } from '../context/FinanceContext';
import Card from '../components/ui/Card';
import StatCard from '../components/modules/dashboard/StatCard';
import { Wallet, TrendingUp, Landmark } from 'lucide-react';
import { useTranslation } from 'react-i18next';

const Dashboard = () => {
  const { configuration, financials } = useFinance();
  const { t } = useTranslation();

  // Basic KPI Calculations
  let totalLiquidity = 0;
  let totalInvested = 0;
  configuration.assets.forEach(a => {
      const bal = financials.assetBalances[a.id] || 0;
      if (a.type === 'LIQUIDITY' || a.type === 'PHYSICAL') totalLiquidity += bal;
      else totalInvested += bal;
  });
  const totalNetWorth = totalLiquidity + totalInvested;

  return (
    <div className="pb-12 animate-in fade-in duration-500">
      
      {/* 1. Header KPIs - High Density */}
      <section className="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
         <StatCard 
            title={t('sidebar.net_worth')} 
            value={totalNetWorth} 
            icon={Landmark} 
            colorClass="text-emerald-500 bg-emerald-100 dark:text-emerald-400 dark:bg-emerald-900"
         />
         <StatCard 
            title={t('dashboard.liquidity')}
            value={totalLiquidity} 
            icon={Wallet} 
            colorClass="text-blue-500 bg-blue-100 dark:text-blue-400 dark:bg-blue-900"
         />
         <StatCard 
            title={t('dashboard.investments')}
            value={totalInvested} 
            icon={TrendingUp} 
            colorClass="text-amber-500 bg-amber-100 dark:text-amber-400 dark:bg-amber-900"
         />
      </section>

      {/* 2. Main Grid: Strategy & Funds */}
      <section className="grid grid-cols-1 lg:grid-cols-3 gap-6">
          
          {/* Left Column: Strategy */}
          <div className="lg:col-span-1">
              <StrategyChecklist />
          </div>

          {/* Right Column: Funds & Details */}
          <div className="lg:col-span-2 space-y-6">
              <div className="flex justify-between items-center mb-1">
                 <h3 className="font-bold text-base text-slate-800 dark:text-white">{t('dashboard.funds_title')}</h3>
              </div>
              <FundsList />
              
              {/* Fallback for empty state */}
              {(!configuration.sinkingFunds || configuration.sinkingFunds.length === 0) && (
                  <Card className="text-center py-12 border-dashed">
                      <p className="text-slate-500">{t('dashboard.no_funds')}</p>
                  </Card>
              )}
          </div>

      </section>
    </div>
  );
};

export default Dashboard;