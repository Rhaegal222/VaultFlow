import React, { useState } from 'react';
import { NavLink, Outlet, useLocation } from 'react-router-dom';
import { LayoutDashboard, Gavel, PiggyBank, WalletCards, Search, Bell, Menu, X, Calculator, TrendingUp, Settings, ChevronDown, Plus, Lock, Unlock, Trash2, LogOut, Download, AlertTriangle, ChevronLeft, ChevronRight, Calendar, Globe } from 'lucide-react';
import { useFinance } from '../context/FinanceContext';
import { formatCurrency, calculateAuctionBreakdown, calculateMonthlyProgress, calculateAnnualProgress, getSystemInsights } from '../services/financeService';
import { StatementStatus } from '../types';
import ConfigurationModal from './modals/configuration';
import ThemeToggle from './ThemeToggle';
import NotificationToast from './NotificationToast';
import NotificationCenter from './NotificationCenter';
import AppFooter from './ui/AppFooter';
import { VaultFlowLogo, VaultFlowIcon } from './icons/BrandIcons';
import { useTranslation } from 'react-i18next';

const Layout = () => {
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const [configOpen, setConfigOpen] = useState(false);
  const [logoutModalOpen, setLogoutModalOpen] = useState(false);
  const [notificationCenterOpen, setNotificationCenterOpen] = useState(false);
  const [activeNotifTab, setActiveNotifTab] = useState<'ALERTS' | 'STRATEGY'>('ALERTS');
  
  const { isFirstRun, isDirty, endSession, exportSession, notifications, financials, configuration, transactions } = useFinance();
  const { t } = useTranslation();

  const systemInsights = getSystemInsights({
      financials, configuration, transactions, isFinalized: false
  }, isDirty);
  
  const unreadCount = notifications.filter(n => !n.isRead).length + systemInsights.length;

  React.useEffect(() => {
    if (isFirstRun) {
        setConfigOpen(true);
    }
  }, [isFirstRun]);

  const handleLogoutClick = () => {
      if (isDirty) {
          setLogoutModalOpen(true);
      } else {
          endSession();
      }
  };

  const handleOpenStrategy = () => {
      setActiveNotifTab('STRATEGY');
      setNotificationCenterOpen(true);
  };

  const handleOpenAlerts = () => {
      setActiveNotifTab('ALERTS');
      setNotificationCenterOpen(true);
  };

  const handleSaveAndExit = () => {
      const data = exportSession();
      const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      link.download = `VaultFlow_BACKUP_${new Date().toISOString().slice(0,10)}.json`;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
      setTimeout(() => {
          endSession();
      }, 1000);
  };
  
  return (
    <div className="min-h-screen flex bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 font-sans selection:bg-emerald-500/30 transition-colors duration-300">
      
      <NotificationToast />

      <NotificationCenter 
        isOpen={notificationCenterOpen} 
        onClose={() => setNotificationCenterOpen(false)} 
        onLogout={handleLogoutClick}
        initialTab={activeNotifTab}
      />

      <ConfigurationModal isOpen={configOpen} onClose={() => setConfigOpen(false)} />

      {logoutModalOpen && (
        <div className="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm animate-in fade-in duration-200">
            <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-md shadow-2xl p-6">
                <div className="flex items-center gap-3 text-orange-500 mb-4">
                    <AlertTriangle size={32} />
                    <h2 className="text-xl font-bold text-slate-900 dark:text-white">Modifiche non salvate!</h2>
                </div>
                <p className="text-slate-600 dark:text-slate-400 mb-6">
                    Hai delle modifiche in sospeso. Se esci ora senza scaricare il file, <strong>i dati andranno persi per sempre</strong>.
                </p>
                <div className="space-y-3">
                    <button 
                        onClick={handleSaveAndExit}
                        className="w-full py-3 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl flex items-center justify-center gap-2 shadow-lg shadow-emerald-500/20"
                    >
                        <Download size={18} /> Salva & Esci
                    </button>
                    <button 
                        onClick={endSession}
                        className="w-full py-3 bg-slate-100 dark:bg-slate-800 hover:bg-rose-100 dark:hover:bg-rose-900/30 text-slate-700 dark:text-slate-300 hover:text-rose-600 dark:hover:text-rose-400 font-medium rounded-xl flex items-center justify-center gap-2 transition-colors"
                    >
                        <LogOut size={18} /> Esci senza salvare
                    </button>
                    <button 
                        onClick={() => setLogoutModalOpen(false)}
                        className="w-full py-2 text-sm text-slate-500 hover:text-slate-800 dark:hover:text-slate-200"
                    >
                        Annulla
                    </button>
                </div>
            </div>
        </div>
      )}

      {/* Desktop Sidebar (w-64) */}
      <aside className="hidden md:flex w-64 flex-col bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 fixed inset-y-0 left-0 z-40 overflow-y-auto custom-scrollbar transition-colors duration-300">
        <SidebarContent onOpenConfig={() => setConfigOpen(true)} onOpenStrategy={handleOpenStrategy} />
      </aside>

      {/* Mobile Header */}
      <div className="md:hidden fixed top-0 left-0 right-0 h-16 bg-white/80 dark:bg-slate-900/80 backdrop-blur-md border-b border-slate-200 dark:border-slate-800 flex items-center justify-between px-4 z-50 transition-colors duration-300">
        <VaultFlowLogo size={24} />
        <div className="flex items-center gap-2">
            <button onClick={handleLogoutClick} className="p-2 text-slate-600 dark:text-slate-300 relative">
               <LogOut size={20} />
               {isDirty && <span className="absolute top-2 right-2 w-2 h-2 bg-orange-500 rounded-full border border-white dark:border-slate-900"></span>}
            </button>
            <ThemeToggle />
            <button onClick={() => setMobileMenuOpen(!mobileMenuOpen)} className="text-slate-600 dark:text-slate-300">
            {mobileMenuOpen ? <X /> : <Menu />}
            </button>
        </div>
      </div>

      {/* Mobile Drawer */}
      {mobileMenuOpen && (
        <div className="md:hidden fixed inset-0 z-40 bg-white dark:bg-slate-950 pt-20 px-4">
           <SidebarContent onItemClick={() => setMobileMenuOpen(false)} onOpenConfig={() => setConfigOpen(true)} onOpenStrategy={handleOpenStrategy} />
        </div>
      )}

      {/* Main Content Area - Centered Layout */}
      <main className="flex-1 md:ml-64 flex flex-col items-center w-full transition-all duration-300">
        <div className="w-full max-w-7xl mx-auto p-4 md:p-8 mt-16 md:mt-0 space-y-8">
          <Header 
            onLogout={handleLogoutClick} 
            isDirty={isDirty} 
            onOpenNotifications={handleOpenAlerts}
            unreadCount={unreadCount}
          />
          <Outlet />
        </div>
      </main>

      {/* Mobile Bottom Nav */}
      <nav className="md:hidden fixed bottom-0 left-0 right-0 bg-white/95 dark:bg-slate-900/95 backdrop-blur-lg border-t border-slate-200 dark:border-slate-800 flex justify-around items-center p-2 z-50 pb-safe transition-colors duration-300">
        <NavItem to="/" icon={<LayoutDashboard size={20} />} label={t('sidebar.active_statement')} />
        <NavItem to="/auctions" icon={<Gavel size={20} />} label="Aste" />
        <NavItem to="/garage" icon={<PiggyBank size={20} />} label="Fondi" />
        <NavItem to="/cashflow" icon={<WalletCards size={20} />} label="Flusso" />
      </nav>
    </div>
  );
};

// --- Sidebar Components ---

const SidebarContent = ({ onItemClick, onOpenConfig, onOpenStrategy }: { onItemClick?: () => void, onOpenConfig: () => void, onOpenStrategy: () => void }) => {
  const { financials, activeYear, configuration, status, viewMonth, setViewMonth, switchLanguage } = useFinance();
  const { t, i18n } = useTranslation();
  
  let totalNetWorth = 0;
  if(financials.assetBalances) Object.values(financials.assetBalances).forEach(v => totalNetWorth += v);
  if(financials.fundBalances) Object.values(financials.fundBalances).forEach(v => totalNetWorth += v);
  
  const monthlyProgress = calculateMonthlyProgress(financials, configuration, viewMonth);
  const annualProgress = calculateAnnualProgress(financials, configuration);

  const monthNames = ["Gennaio", "Febbraio", "Marzo", "Aprile", "Maggio", "Giugno", "Luglio", "Agosto", "Settembre", "Ottobre", "Novembre", "Dicembre"];

  const handlePrevMonth = () => setViewMonth(Math.max(0, viewMonth - 1));
  const handleNextMonth = () => setViewMonth(Math.min(11, viewMonth + 1));

  return (
    <div className="flex flex-col h-full p-4 space-y-6">
      {/* Logo Area */}
      <div className="hidden md:flex items-center justify-center md:justify-start mb-2 pl-2">
         <VaultFlowLogo size={32} />
      </div>
      
      {/* TEMPORAL CONTROL PANEL */}
      <div className="hidden md:block space-y-4">
          <div className="flex justify-between items-center">
             <div className="text-[10px] uppercase font-bold text-slate-500 dark:text-slate-400 flex items-center gap-1">
                 <Calendar size={10} /> {t('sidebar.temporal_panel')}
             </div>
             {status === StatementStatus.FINALIZED && <Lock size={10} className="text-emerald-500" />}
          </div>
          
          {/* Annual Progress */}
          <div className="bg-slate-50 dark:bg-slate-800/50 p-3 rounded-xl border border-slate-200 dark:border-slate-700/50">
             <div className="flex justify-between text-[10px] font-bold text-slate-400 mb-1">
                 <span>{t('common.year')} {activeYear}</span>
                 <span className="text-emerald-500">{annualProgress}%</span>
             </div>
             <div className="w-full h-1 bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden">
                <div 
                   className="h-full bg-emerald-500 transition-all duration-700"
                   style={{ width: `${annualProgress}%` }}
                ></div>
             </div>
          </div>

          {/* Month Switcher */}
          <div className="flex items-center justify-between bg-slate-100 dark:bg-slate-800 rounded-lg p-1">
              <button 
                onClick={handlePrevMonth}
                disabled={viewMonth === 0}
                className="p-1 text-slate-400 hover:text-slate-800 dark:hover:text-white disabled:opacity-30 transition-colors"
              >
                  <ChevronLeft size={16} />
              </button>
              <span className="text-xs font-bold text-slate-700 dark:text-slate-200 w-24 text-center select-none">
                  {monthNames[viewMonth]}
              </span>
              <button 
                onClick={handleNextMonth}
                disabled={viewMonth === 11}
                className="p-1 text-slate-400 hover:text-slate-800 dark:hover:text-white disabled:opacity-30 transition-colors"
              >
                  <ChevronRight size={16} />
              </button>
          </div>

          {/* Monthly Completion Bar - Clickable for Strategy */}
          <div className="group cursor-pointer" onClick={onOpenStrategy}>
             <div className="flex justify-between text-[10px] text-slate-400 mb-1 group-hover:text-emerald-500 transition-colors">
                <span>{t('sidebar.monthly_progress')}</span>
                <span className="font-mono">{monthlyProgress}%</span>
             </div>
             <div className="w-full h-1.5 bg-slate-200 dark:bg-slate-800 rounded-full overflow-hidden">
                <div 
                   className="h-full bg-gradient-to-r from-blue-500 to-emerald-500 transition-all duration-700 group-hover:from-emerald-400 group-hover:to-emerald-600"
                   style={{ width: `${monthlyProgress}%` }}
                ></div>
             </div>
          </div>
      </div>

      {/* 1. Net Worth Overview Widget */}
      <div className="bg-slate-100 dark:bg-slate-900 rounded-xl p-4 border border-slate-200 dark:border-slate-800 transition-colors duration-300">
        <div className="flex items-center gap-2 text-slate-500 dark:text-slate-400 text-xs uppercase font-bold mb-1">
          <TrendingUp size={12} /> {t('sidebar.net_worth')}
        </div>
        <div className="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
          {formatCurrency(totalNetWorth, i18n.language)}
        </div>
        <div className="flex gap-1 mt-2">
           <div className="h-1 flex-1 bg-emerald-500 rounded-full"></div>
           <div className="h-1 flex-1 bg-blue-500 rounded-full"></div>
           <div className="h-1 flex-[0.2] bg-orange-500 rounded-full"></div>
        </div>
      </div>

      {/* 2. Primary Navigation */}
      <nav className="space-y-1">
        <SidebarLink to="/" icon={<LayoutDashboard size={18} />} label={t('sidebar.active_statement')} onClick={onItemClick} />
        <SidebarLink to="/auctions" icon={<Gavel size={18} />} label={t('sidebar.auction_manager')} onClick={onItemClick} />
        <SidebarLink to="/garage" icon={<PiggyBank size={18} />} label={t('sidebar.funds_goals')} onClick={onItemClick} />
        <SidebarLink to="/cashflow" icon={<WalletCards size={18} />} label={t('sidebar.cash_flow')} onClick={onItemClick} />
        
        <button 
          onClick={() => { if(onItemClick) onItemClick(); onOpenConfig(); }}
          className="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors text-sm font-medium text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800/50"
        >
            <Settings size={18} />
            {t('sidebar.configuration')}
        </button>
      </nav>

      <hr className="border-slate-200 dark:border-slate-800" />

      {/* 4. Quick Bid Calculator Widget */}
      <div className="bg-slate-100 dark:bg-slate-900 rounded-xl p-4 border border-slate-200 dark:border-slate-800 shadow-inner transition-colors duration-300">
        <QuickBidWidget />
      </div>

      <div className="mt-auto pt-4 space-y-4">
        {/* Language Switcher */}
        <div className="flex justify-center gap-2">
             <button 
                onClick={() => switchLanguage('it')}
                className={`text-xs px-2 py-1 rounded-lg transition-colors font-bold ${i18n.language === 'it' ? 'bg-slate-200 dark:bg-slate-800 text-emerald-600 dark:text-emerald-400' : 'text-slate-400 hover:text-slate-600 dark:hover:text-slate-300'}`}
             >
                 IT
             </button>
             <span className="text-slate-300 dark:text-slate-700">|</span>
             <button 
                onClick={() => switchLanguage('en')}
                className={`text-xs px-2 py-1 rounded-lg transition-colors font-bold ${i18n.language === 'en' ? 'bg-slate-200 dark:bg-slate-800 text-emerald-600 dark:text-emerald-400' : 'text-slate-400 hover:text-slate-600 dark:hover:text-slate-300'}`}
             >
                 EN
             </button>
        </div>
        <AppFooter />
      </div>
    </div>
  );
};

const QuickBidWidget = () => {
  const [val, setVal] = useState<number | ''>('');
  const result = val ? calculateAuctionBreakdown(Number(val)) : null;
  const { t, i18n } = useTranslation();

  return (
    <div>
      <div className="flex items-center gap-2 text-orange-500 dark:text-orange-400 text-xs font-bold mb-3">
        <Calculator size={12} /> {t('sidebar.quick_bid')}
      </div>
      <input 
        type="number" 
        placeholder="Martello (es. 5000)" 
        className="w-full bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded text-xs p-2 mb-3 text-slate-900 dark:text-white focus:ring-1 focus:ring-orange-500 outline-none transition-colors duration-300"
        value={val}
        onChange={e => setVal(Number(e.target.value))}
      />
      {result && (
        <div className="space-y-1 text-xs">
          <div className="flex justify-between text-slate-500 dark:text-slate-400">
            <span>Diritti (15%)</span>
            <span>{formatCurrency(result.buyersPremium, i18n.language)}</span>
          </div>
          <div className="flex justify-between text-slate-500 dark:text-slate-400">
            <span>Fissi</span>
            <span>{formatCurrency(result.fixedFee, i18n.language)}</span>
          </div>
          <div className="flex justify-between text-slate-900 dark:text-white font-bold pt-1 border-t border-slate-200 dark:border-slate-800 mt-1">
            <span>TOTALE</span>
            <span className="text-orange-500 dark:text-orange-400">{formatCurrency(result.totalCost, i18n.language)}</span>
          </div>
        </div>
      )}
    </div>
  );
};

const SidebarLink = ({ to, icon, label, onClick }: any) => (
  <NavLink
    to={to}
    onClick={onClick}
    className={({ isActive }) =>
      `flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors text-sm font-medium ${
        isActive 
          ? 'bg-slate-200 dark:bg-slate-800 text-emerald-600 dark:text-emerald-400 border border-slate-300 dark:border-slate-700/50' 
          : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800/50'
      }`
    }
  >
    {icon}
    {label}
  </NavLink>
);

const NavItem = ({ to, icon, label }: any) => (
  <NavLink
    to={to}
    className={({ isActive }) =>
      `flex flex-col items-center gap-1 p-2 rounded-xl transition-all ${
        isActive 
          ? 'text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20' 
          : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800'
      }`
    }
  >
    {icon}
    <span className="text-[10px] font-medium">{label}</span>
  </NavLink>
);

const Header = ({ onLogout, isDirty, onOpenNotifications, unreadCount }: { onLogout: () => void, isDirty: boolean, onOpenNotifications: () => void, unreadCount: number }) => {
    const { activeYear, availableYears, changeYear, createNewYear, deleteYear, finalizeYear, status } = useFinance();
    const [dropdownOpen, setDropdownOpen] = useState(false);
    const { t } = useTranslation();

    const handleYearChange = (year: number) => {
        changeYear(year);
        setDropdownOpen(false);
    };

    const handleCreateNextYear = () => {
        const nextYear = activeYear + 1;
        createNewYear(nextYear);
        setDropdownOpen(false);
    };

    const handleDelete = () => {
        deleteYear(activeYear);
        setDropdownOpen(false);
    };

    const handleFinalize = () => {
        finalizeYear(activeYear);
        setDropdownOpen(false);
    };

    return (
        <header className="hidden md:flex items-center justify-between mb-8">
            <div className="flex items-center gap-4">
                <div className="flex items-center gap-3">
                   <h2 className="text-2xl font-bold text-slate-800 dark:text-white">{t('sidebar.active_statement')}</h2>
                   <div className={`px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider border ${
                       status === StatementStatus.FINALIZED ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20' : 
                       status === StatementStatus.CONFIGURED ? 'bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-500/20' : 
                       'bg-slate-200 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border-slate-300 dark:border-slate-700'
                   }`}>
                       {status}
                   </div>
                </div>
                
                {/* Year Selector Dropdown */}
                <div className="relative">
                    <button 
                        onClick={() => setDropdownOpen(!dropdownOpen)}
                        className="flex items-center gap-2 px-3 py-1.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors"
                    >
                        <span>{t('common.year')} {activeYear}</span>
                        <ChevronDown size={14} />
                    </button>

                    {dropdownOpen && (
                        <div className="absolute top-full left-0 mt-2 w-56 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl z-50 overflow-hidden animate-in fade-in zoom-in-95 duration-100">
                             <div className="py-1">
                                {availableYears.map(year => (
                                    <button 
                                        key={year} 
                                        onClick={() => handleYearChange(year)}
                                        className={`w-full text-left px-4 py-2 text-sm flex items-center justify-between ${year === activeYear ? 'bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400 font-bold' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800'}`}
                                    >
                                        {t('common.year')} {year}
                                        {year === activeYear && <div className="w-1.5 h-1.5 rounded-full bg-emerald-500"></div>}
                                    </button>
                                ))}
                                <div className="h-px bg-slate-200 dark:bg-slate-700 my-1"></div>
                                <button 
                                    onClick={handleCreateNextYear}
                                    className="w-full text-left px-4 py-2 text-sm text-emerald-600 dark:text-emerald-400 hover:bg-slate-50 dark:hover:bg-slate-800 font-medium flex items-center gap-2"
                                >
                                    <Plus size={14} /> Nuovo Anno {activeYear + 1}
                                </button>
                                
                                <div className="h-px bg-slate-200 dark:bg-slate-700 my-1"></div>
                                
                                <button 
                                    onClick={handleFinalize}
                                    disabled={status === StatementStatus.FINALIZED}
                                    className="w-full text-left px-4 py-2 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    {status === StatementStatus.FINALIZED ? <Lock size={14} /> : <Unlock size={14} />} Finalizza Anno
                                </button>
                                
                                <button 
                                    onClick={handleDelete}
                                    className="w-full text-left px-4 py-2 text-sm text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-900/20 flex items-center gap-2"
                                >
                                    <Trash2 size={14} /> Elimina Rendiconto
                                </button>
                             </div>
                        </div>
                    )}
                </div>
            </div>

            <div className="flex items-center gap-4">
            <div className="relative group">
                <Search className="absolute left-3 top-2.5 text-slate-400 dark:text-slate-500" size={16}/>
                <input type="text" placeholder="Search assets..." className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-full pl-10 pr-4 py-2 text-sm focus:border-emerald-500/50 outline-none w-64 text-slate-700 dark:text-slate-200 transition-colors duration-300" />
            </div>
            
            <div className="flex items-center gap-2">
                <ThemeToggle />
                <div className="relative">
                    <button 
                        onClick={onOpenNotifications}
                        className="bg-white dark:bg-slate-900 p-2 rounded-full border border-slate-200 dark:border-slate-800 hover:text-slate-900 dark:hover:text-white text-slate-500 dark:text-slate-400 transition-colors duration-300 relative"
                    >
                        <Bell size={18} />
                        {unreadCount > 0 && (
                           <span className="absolute top-0 right-0 w-2.5 h-2.5 bg-rose-500 border border-white dark:border-slate-900 rounded-full"></span>
                        )}
                    </button>
                </div>

                <div className="h-8 w-px bg-slate-200 dark:bg-slate-800 mx-1"></div>
                
                {/* LOGOUT BUTTON */}
                <button 
                    onClick={onLogout}
                    className="flex items-center gap-2 bg-slate-100 dark:bg-slate-800 hover:bg-rose-100 dark:hover:bg-rose-900/30 text-slate-600 dark:text-slate-300 hover:text-rose-600 dark:hover:text-rose-400 px-3 py-2 rounded-lg transition-all text-xs font-bold border border-transparent hover:border-rose-200 dark:hover:border-rose-800/50 relative"
                    title="Termina Sessione"
                >
                    <LogOut size={14} />
                    Exit
                    {isDirty && (
                        <span className="absolute -top-1 -right-1 w-2.5 h-2.5 bg-orange-500 rounded-full border-2 border-white dark:border-slate-900 animate-pulse"></span>
                    )}
                </button>

            </div>
            
            </div>
        </header>
    );
};

export default Layout;