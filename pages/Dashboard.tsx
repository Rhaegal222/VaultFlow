import React, { useMemo, useState } from 'react';
import { useFinance } from '../context/FinanceContext';
import { generateProjections, generateSimulatedTrend, formatCurrency, calculateMonthlyVehicleAccrual } from '../services/financeService';
import { CAR_FUND, BUDGET_CONSTANTS } from '../constants';
import { AreaChart, Area, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer, LineChart, Line, PieChart, Pie, Cell } from 'recharts';
import { TrendingUp, Wallet, Landmark, ArrowUpRight, ArrowDownRight, MoreHorizontal, Calendar, ClipboardCheck, MoveRight } from 'lucide-react';
import { AssetType } from '../types';

const COLORS = ['#10b981', '#3b82f6', '#f59e0b', '#6366f1', '#ec4899', '#8b5cf6'];

const Dashboard = () => {
  const { financials, transactions, configuration } = useFinance();
  const [projectionMonths, setProjectionMonths] = useState(12);
  
  // Dynamic Total Net Worth Calculation
  const totalNetWorth = useMemo(() => {
      let sum = financials.carFundBalance;
      Object.values(financials.assetBalances).forEach(v => sum += v);
      return sum;
  }, [financials]);
  
  const projectionData = useMemo(() => generateProjections(financials, configuration, projectionMonths), [financials, configuration, projectionMonths]);
  
  // Aggregated Trends (Simulated for now, could be real historical data later)
  const netWorthTrend = useMemo(() => generateSimulatedTrend(totalNetWorth, 0.05), [totalNetWorth]);
  
  // Aggregate Liquidity Balance
  const liquidityBalance = useMemo(() => {
      return configuration.assets
        .filter(a => a.type === AssetType.LIQUIDITY)
        .reduce((sum, a) => sum + (financials.assetBalances[a.id] || 0), 0);
  }, [configuration, financials]);
  const liquidityTrend = useMemo(() => generateSimulatedTrend(liquidityBalance, 0.02), [liquidityBalance]);

  // Aggregate Invested Balance
  const investedBalance = useMemo(() => {
    return configuration.assets
      .filter(a => a.type === AssetType.INVESTMENT || a.type === AssetType.CRYPTO)
      .reduce((sum, a) => sum + (financials.assetBalances[a.id] || 0), 0);
  }, [configuration, financials]);
  const investedTrend = useMemo(() => generateSimulatedTrend(investedBalance, 0.08), [investedBalance]);

  // Composition Data for Pie Chart
  const allocationData = useMemo(() => {
      const data = configuration.assets.map(asset => ({
          name: asset.name,
          value: financials.assetBalances[asset.id] || 0
      })).filter(d => d.value > 0);
      
      // Add Garage as it's a significant fund
      if (financials.carFundBalance > 0) {
          data.push({ name: `Fondo ${configuration.profile.vehicle.modelName}`, value: financials.carFundBalance });
      }
      return data;
  }, [configuration, financials]);

  // --- Workflow Calculations ---
  
  // 1. Income (Standard Only)
  const totalMonthlyIncome = configuration.incomeSources
    .filter(inc => inc.isStandard && inc.frequency === 'MONTHLY')
    .reduce((sum, inc) => sum + inc.expectedAmount, 0);

  // 2. Reserve
  const carReserve = calculateMonthlyVehicleAccrual(configuration);

  // 3. Lifestyle
  const lifeBudget = configuration.profile.lifestyle.subscriptions + configuration.profile.lifestyle.dailyBudget;

  // 4. Surplus
  const surplusTarget = totalMonthlyIncome - carReserve - lifeBudget;

  // Check for Physical Cash Asset to conditionally render step
  const physicalAsset = configuration.assets.find(a => a.type === AssetType.PHYSICAL && a.trackingEnabled);

  return (
    <div className="space-y-8 animate-in fade-in duration-500">
      
      {/* Protocollo Operativo Mensile Widget */}
      <div className="bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm">
         <div className="flex items-center gap-3 mb-6 border-b border-slate-200 dark:border-slate-800 pb-4">
            <div className="p-2 bg-emerald-100 dark:bg-emerald-900/30 rounded-lg text-emerald-600 dark:text-emerald-400">
                <ClipboardCheck size={24} />
            </div>
            <div>
                <h2 className="text-lg font-bold text-slate-800 dark:text-white">Protocollo Operativo Mensile</h2>
                <p className="text-sm text-slate-500 dark:text-slate-400">Sequenza di allocazione flussi per {configuration.currentYear}</p>
            </div>
         </div>
         
         {/* Stepper Container */}
         <div className="flex flex-col md:flex-row items-center justify-center gap-4 py-4 overflow-x-auto">
             
             <StepCard 
                num={1} 
                title="Entrate Totali" 
                value={formatCurrency(totalMonthlyIncome)} 
                desc="Somma Fonti Standard" 
             />
             
             <div className="text-slate-300 dark:text-slate-600">
                <MoveRight size={24} className="rotate-90 md:rotate-0" />
             </div>

             <StepCard 
                num={2} 
                title={`Riserva ${configuration.profile.vehicle.modelName}`} 
                value={formatCurrency(carReserve)} 
                desc="Accantonamento Fisso" 
                highlight 
             />
             
             <div className="text-slate-300 dark:text-slate-600">
                <MoveRight size={24} className="rotate-90 md:rotate-0" />
             </div>

             {physicalAsset && (
                 <>
                    <StepCard 
                        num={3} 
                        title="Reintegro Cassa" 
                        value="Variabile" 
                        desc={physicalAsset.name} 
                    />
                    <div className="text-slate-300 dark:text-slate-600">
                        <MoveRight size={24} className="rotate-90 md:rotate-0" />
                    </div>
                 </>
             )}

             <StepCard 
                num={physicalAsset ? 4 : 3} 
                title="Budget Vita" 
                value={formatCurrency(lifeBudget)} 
                desc="Spese Variabili + Fisse" 
             />
             
             <div className="text-slate-300 dark:text-slate-600">
                <MoveRight size={24} className="rotate-90 md:rotate-0" />
             </div>

             <StepCard 
                num={physicalAsset ? 5 : 4} 
                title="Surplus Target" 
                value={formatCurrency(surplusTarget)} 
                desc="Investimenti" 
                isResult 
             />

         </div>
      </div>

      {/* KPI Cards Row */}
      <div className="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6">
        <KPI_Card 
          title="Patrimonio Netto" 
          value={totalNetWorth} 
          trendData={netWorthTrend}
          change="+1.2%"
          icon={<Landmark className="text-emerald-500 dark:text-emerald-400" size={20} />} 
        />
        <KPI_Card 
          title="Liquidità Totale" 
          value={liquidityBalance} 
          trendData={liquidityTrend}
          change="+0.2%"
          icon={<Wallet className="text-blue-500 dark:text-blue-400" size={20} />} 
        />
        <KPI_Card 
          title="Investimenti" 
          value={investedBalance} 
          trendData={investedTrend}
          change="+2.4%"
          isPositive={true}
          icon={<TrendingUp className="text-amber-500 dark:text-amber-400" size={20} />} 
        />
      </div>

      {/* Middle Section: Chart & Composition */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        {/* Main Projection Chart */}
        <div className="lg:col-span-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm flex flex-col">
          <div className="flex items-center justify-between mb-6">
            <div>
              <h2 className="text-lg font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2">
                Proiezione Futura
              </h2>
              <p className="text-sm text-slate-500">Crescita stimata basata sui tassi configurati per asset</p>
            </div>
            <div className="flex bg-slate-200 dark:bg-slate-800 rounded-lg p-1 border border-slate-300 dark:border-slate-700">
               {[6, 12, 24].map(m => (
                 <button 
                  key={m}
                  onClick={() => setProjectionMonths(m)}
                  className={`px-3 py-1 text-xs font-medium rounded-md transition-all ${projectionMonths === m ? 'bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow' : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200'}`}
                 >
                   {m}M
                 </button>
               ))}
            </div>
          </div>
          
          <div className="flex-1 min-h-[250px]">
            <ResponsiveContainer width="100%" height="100%">
              <AreaChart data={projectionData} margin={{ top: 10, right: 0, left: -20, bottom: 0 }}>
                <defs>
                  <linearGradient id="colorTotal" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="5%" stopColor="#10b981" stopOpacity={0.3}/>
                    <stop offset="95%" stopColor="#10b981" stopOpacity={0}/>
                  </linearGradient>
                </defs>
                <CartesianGrid strokeDasharray="3 3" stroke="#334155" vertical={false} opacity={0.2} />
                <XAxis 
                  dataKey="month" 
                  stroke="#64748b" 
                  fontSize={11} 
                  tickLine={false} 
                  axisLine={false} 
                  tickMargin={10}
                />
                <YAxis 
                  stroke="#64748b" 
                  fontSize={11} 
                  tickLine={false} 
                  axisLine={false}
                  tickFormatter={(value) => `${(value / 1000).toFixed(0)}k`} 
                />
                <Tooltip 
                  contentStyle={{ backgroundColor: '#0f172a', borderColor: '#334155', borderRadius: '12px', color: '#f1f5f9' }}
                  itemStyle={{ color: '#94a3b8', fontSize: '12px' }}
                  labelStyle={{ color: '#e2e8f0', marginBottom: '8px', fontWeight: 600 }}
                  formatter={(value: number, name: string) => [formatCurrency(value), name === 'total' ? 'Totale' : name]}
                />
                <Area 
                  type="monotone" 
                  dataKey="total" 
                  stroke="#10b981" 
                  strokeWidth={3}
                  fillOpacity={1} 
                  fill="url(#colorTotal)" 
                  activeDot={{ r: 6, strokeWidth: 0 }}
                />
              </AreaChart>
            </ResponsiveContainer>
          </div>
        </div>

        {/* Portfolio Composition */}
        <div className="bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm flex flex-col">
          <h2 className="text-lg font-bold text-slate-800 dark:text-slate-100 mb-2">Composizione</h2>
          <p className="text-sm text-slate-500 mb-6">Distribuzione attuale degli asset</p>
          
          <div className="flex-1 min-h-[200px] relative">
            <ResponsiveContainer width="100%" height="100%">
              <PieChart>
                <Pie
                  data={allocationData}
                  cx="50%"
                  cy="50%"
                  innerRadius={60}
                  outerRadius={80}
                  paddingAngle={5}
                  dataKey="value"
                  stroke="none"
                >
                  {allocationData.map((entry, index) => (
                    <Cell key={`cell-${index}`} fill={COLORS[index % COLORS.length]} />
                  ))}
                </Pie>
                <Tooltip 
                   contentStyle={{ backgroundColor: '#0f172a', borderColor: '#334155', borderRadius: '8px' }}
                   itemStyle={{ color: '#f1f5f9' }}
                   formatter={(value: number) => formatCurrency(value)}
                />
              </PieChart>
            </ResponsiveContainer>
            {/* Center Text */}
            <div className="absolute inset-0 flex items-center justify-center pointer-events-none">
               <div className="text-center">
                 <span className="text-xs text-slate-500">Totale</span>
                 <p className="font-bold text-slate-800 dark:text-slate-200">{formatCurrency(totalNetWorth)}</p>
               </div>
            </div>
          </div>
          
          <div className="mt-4 space-y-3">
             {allocationData.map((item, index) => (
               <div key={index} className="flex justify-between items-center text-sm">
                 <div className="flex items-center gap-2">
                    <div className="w-3 h-3 rounded-full" style={{ backgroundColor: COLORS[index % COLORS.length] }}></div>
                    <span className="text-slate-600 dark:text-slate-300">{item.name}</span>
                 </div>
                 <span className="font-medium text-slate-800 dark:text-slate-200">{item.value > 0 ? ((item.value / totalNetWorth) * 100).toFixed(1) : 0}%</span>
               </div>
             ))}
          </div>
        </div>
      </div>

      {/* Recent Transactions Table */}
      <div className="bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden shadow-sm">
         <div className="p-6 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center">
            <h2 className="text-lg font-bold text-slate-800 dark:text-slate-100">Transazioni Recenti</h2>
            <button className="text-slate-400 hover:text-slate-600 dark:hover:text-white p-1"><MoreHorizontal size={20}/></button>
         </div>
         <div className="overflow-x-auto">
           <table className="w-full text-left text-sm text-slate-600 dark:text-slate-400">
             <thead className="bg-slate-100 dark:bg-slate-950/50 text-xs uppercase font-medium text-slate-500">
               <tr>
                 <th className="px-6 py-4">Data</th>
                 <th className="px-6 py-4">Descrizione</th>
                 <th className="px-6 py-4">Categoria</th>
                 <th className="px-6 py-4 text-right">Importo</th>
               </tr>
             </thead>
             <tbody className="divide-y divide-slate-200 dark:divide-slate-800">
               {[...transactions].sort((a,b) => new Date(b.date).getTime() - new Date(a.date).getTime()).slice(0, 5).map((t) => (
                 <tr key={t.id} className="hover:bg-slate-100/50 dark:hover:bg-slate-800/30 transition-colors">
                   <td className="px-6 py-4 whitespace-nowrap flex items-center gap-2">
                      <Calendar size={14} className="text-slate-400 dark:text-slate-600"/>
                      {new Date(t.date).toLocaleDateString('it-IT')}
                   </td>
                   <td className="px-6 py-4 font-medium text-slate-800 dark:text-slate-200">{t.description}</td>
                   <td className="px-6 py-4">
                      <span className="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-slate-200 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-300">
                        {t.category}
                      </span>
                   </td>
                   <td className={`px-6 py-4 text-right font-bold ${t.type === 'INCOME' ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-800 dark:text-slate-200'}`}>
                     {t.type === 'INCOME' ? '+' : '-'} {formatCurrency(t.amount)}
                   </td>
                 </tr>
               ))}
             </tbody>
           </table>
         </div>
         {transactions.length === 0 && (
            <div className="p-8 text-center text-slate-500">Nessuna transazione recente.</div>
         )}
      </div>

    </div>
  );
};

// --- Components ---

const StepCard = ({ num, title, value, desc, highlight, isResult }: any) => (
    <div className={`
        relative w-64 p-5 rounded-xl border flex flex-col items-center text-center transition-all duration-300
        ${isResult 
          ? 'bg-emerald-600 text-white border-emerald-500 shadow-xl shadow-emerald-500/20 scale-105 z-10' 
          : highlight 
            ? 'bg-white dark:bg-slate-900 border-orange-200 dark:border-orange-500/30 shadow-lg shadow-orange-500/5' 
            : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 shadow-sm'
        }
    `}>
        {/* Number Badge */}
        <div className={`
            w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold mb-3
            ${isResult 
              ? 'bg-white text-emerald-600 shadow-sm' 
              : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400'
            }
        `}>
            {num}
        </div>
        
        <p className={`text-[10px] font-bold uppercase tracking-widest mb-2 ${isResult ? 'text-emerald-100' : 'text-slate-400 dark:text-slate-500'}`}>
            {title}
        </p>
        
        <div className={`text-xl font-bold mb-1 ${isResult ? 'text-white' : 'text-slate-900 dark:text-white'}`}>
            {value}
        </div>
        
        <p className={`text-[11px] font-medium ${isResult ? 'text-emerald-100' : 'text-slate-500 dark:text-slate-400'}`}>
            {desc}
        </p>
        
        {highlight && !isResult && (
           <div className="absolute top-0 right-0 w-2 h-2 rounded-full bg-orange-500 m-2"></div>
        )}
    </div>
);

const KPI_Card = ({ title, value, trendData, change, isPositive = true, icon }: any) => {
  return (
    <div className="bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-lg hover:border-slate-300 dark:hover:border-slate-700 transition-colors relative overflow-hidden group">
      
      {/* Content */}
      <div className="relative z-10">
        <div className="flex justify-between items-start mb-2">
          <div className="p-2 bg-slate-200 dark:bg-slate-800/50 rounded-lg border border-slate-300 dark:border-slate-700/50 group-hover:bg-slate-300 dark:group-hover:bg-slate-800 transition-colors">
            {icon}
          </div>
          <div className={`flex items-center gap-0.5 text-xs font-bold px-2 py-1 rounded-full border ${isPositive ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20' : 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20'}`}>
             {isPositive ? <ArrowUpRight size={14} /> : <ArrowDownRight size={14} />}
             {change}
          </div>
        </div>
        
        <p className="text-slate-500 dark:text-slate-400 text-xs font-medium uppercase tracking-wider mb-1">{title}</p>
        <h3 className="text-2xl lg:text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{formatCurrency(value)}</h3>
      </div>

      {/* Sparkline Background */}
      <div className="absolute bottom-0 left-0 right-0 h-16 opacity-30 group-hover:opacity-50 transition-opacity pointer-events-none">
        <ResponsiveContainer width="100%" height="100%">
          <LineChart data={trendData}>
            <Line 
              type="monotone" 
              dataKey="value" 
              stroke={isPositive ? "#10b981" : "#3b82f6"} 
              strokeWidth={3} 
              dot={false} 
            />
          </LineChart>
        </ResponsiveContainer>
      </div>
    </div>
  );
};

export default Dashboard;