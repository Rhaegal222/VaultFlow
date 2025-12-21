import React, { createContext, useContext, useState, ReactNode, useCallback } from 'react';
import { FinancialState, AuctionItem, Transaction, AppConfiguration, YearlyData, UserProfile, Notification, StatementStatus, ProtocolData, AssetType } from '../types';
import { DEFAULT_CONFIG, DEFAULT_ASSETS } from '../constants';
import { checkStatementReadiness } from '../services/financeService';

interface FinanceContextType {
  // Session State
  sessionActive: boolean;
  isDirty: boolean;

  // Data
  financials: FinancialState;
  configuration: AppConfiguration;
  transactions: Transaction[];
  status: StatementStatus;
  auctions: AuctionItem[];
  notifications: Notification[];
  activeYear: number;
  availableYears: number[];

  // Session Management
  startSession: () => void;
  loadSession: (data: any) => void;
  endSession: () => void;
  exportSession: () => ProtocolData;
  resetData: () => void;
  setDirty: (value: boolean) => void;

  // Actions
  changeYear: (year: number) => void;
  createNewYear: (year: number) => void;
  deleteYear: (year: number) => void;
  finalizeYear: (year: number) => void;
  updateFinancials: (data: Partial<FinancialState>) => void;
  updateConfiguration: (data: Partial<AppConfiguration>) => void;
  addAuction: (auction: AuctionItem) => void;
  removeAuction: (id: string) => void;
  initializeYear: (assetBalances: Record<string, number>, carFund: number, profileData?: Partial<UserProfile>) => void;
  
  // Notification Actions
  addNotification: (type: Notification['type'], title: string, message: string) => void;
  markNotificationRead: (id: string) => void;
  clearNotifications: () => void;

  isFirstRun: boolean;
}

const FinanceContext = createContext<FinanceContextType | undefined>(undefined);

interface FinanceProviderProps {
  children: ReactNode;
}

export const FinanceProvider: React.FC<FinanceProviderProps> = ({ children }) => {
  const currentSystemYear = new Date().getFullYear();
  
  // Stateless Memory
  const [sessionActive, setSessionActive] = useState(false);
  const [isDirty, setIsDirty] = useState(false);
  
  const [activeYear, setActiveYear] = useState<number>(currentSystemYear);
  const [yearsData, setYearsData] = useState<Record<number, YearlyData>>({});
  const [auctions, setAuctions] = useState<AuctionItem[]>([]);
  const [notifications, setNotifications] = useState<Notification[]>([]);
  const [isFirstRun, setIsFirstRun] = useState(true);

  // Helper to create default data (v1.7.0 structure)
  const createDefaultYearData = (year: number, defaults: Partial<YearlyData> = {}): YearlyData => {
    const initialAssetBalances: Record<string, number> = {};
    DEFAULT_ASSETS.forEach(a => initialAssetBalances[a.id] = 0);

    return {
      financials: {
        assetBalances: initialAssetBalances,
        carFundBalance: 0,
        newCarSavings: 0,
        ...defaults.financials
      },
      configuration: {
        ...DEFAULT_CONFIG,
        currentYear: year,
        ...defaults.configuration
      },
      transactions: defaults.transactions || [],
      isFinalized: false
    };
  };

  const startSession = useCallback(() => {
    const initialYear = createDefaultYearData(currentSystemYear);
    setYearsData({ [currentSystemYear]: initialYear });
    setActiveYear(currentSystemYear);
    setAuctions([]);
    setNotifications([
      {
        id: 'welcome-fresh',
        type: 'TIP',
        title: 'Benvenuto in VaultFlow',
        message: 'Configura i tuoi asset e le tue entrate per iniziare.',
        isRead: false,
        timestamp: Date.now()
      }
    ]);
    setIsFirstRun(true);
    setSessionActive(true);
    setIsDirty(false);
  }, [currentSystemYear]);

  // Migration Logic
  const migrateLegacyData = (legacyData: any): Record<number, YearlyData> => {
    const newYearsData: Record<number, YearlyData> = {};
    
    Object.keys(legacyData.yearsData).forEach(key => {
        const year = Number(key);
        const oldYear = legacyData.yearsData[year];
        
        // Check if legacy (has cashBalance)
        if (oldYear.financials.cashBalance !== undefined) {
             const newBalances: Record<string, number> = {};
             // Map legacy balances to default IDs
             newBalances['bancoposta'] = oldYear.financials.bankBalance || 0;
             newBalances['trade-republic-cash'] = oldYear.financials.cashBalance || 0;
             newBalances['trade-republic-pac'] = oldYear.financials.investmentBalance || 0;
             newBalances['physical-cash'] = oldYear.financials.physicalCash || 0;

             // Map legacy Income
             const legacyProfile = oldYear.configuration.profile;
             const newIncome = [{
                 id: 'legacy-salary',
                 label: 'Stipendio (Legacy)',
                 expectedAmount: legacyProfile.income?.salary || 0,
                 frequency: 'MONTHLY' as const,
                 isStandard: true
             }];
             if (legacyProfile.income?.pension > 0) {
                 newIncome.push({
                     id: 'legacy-pension',
                     label: 'Pensione',
                     expectedAmount: legacyProfile.income.pension,
                     frequency: 'MONTHLY' as const,
                     isStandard: true
                 });
             }

             newYearsData[year] = {
                 ...oldYear,
                 financials: {
                     assetBalances: newBalances,
                     carFundBalance: oldYear.financials.carFundBalance,
                     newCarSavings: oldYear.financials.newCarSavings
                 },
                 configuration: {
                     ...oldYear.configuration,
                     incomeSources: newIncome,
                     assets: DEFAULT_ASSETS,
                     // Remove legacy rates if present, handled by assets now
                 }
             };
        } else {
            // Already v1.7.0+
            newYearsData[year] = oldYear;
        }
    });
    return newYearsData;
  };

  const loadSession = useCallback((data: any) => {
    const migratedYears = migrateLegacyData(data);
    setYearsData(migratedYears);
    setAuctions(data.auctions || []);
    setNotifications(data.notifications || []);
    setActiveYear(data.activeYear);
    setIsFirstRun(false);
    setSessionActive(true);
    setIsDirty(false);
    
    setNotifications(prev => [{
        id: crypto.randomUUID(),
        type: 'MILESTONE',
        title: 'VaultFlow Caricato',
        message: `Dati caricati e migrati alla versione 1.7.0.`,
        isRead: false,
        timestamp: Date.now()
    }, ...prev]);
  }, []);

  const endSession = useCallback(() => {
    setYearsData({});
    setAuctions([]);
    setNotifications([]);
    setSessionActive(false);
    setIsDirty(false);
  }, []);

  const exportSession = useCallback((): ProtocolData => {
    return {
      meta: {
        version: '1.7.0',
        timestamp: Date.now()
      },
      activeYear,
      yearsData,
      auctions,
      notifications
    };
  }, [activeYear, yearsData, auctions, notifications]);

  // Derived Accessors
  const currentData = yearsData[activeYear] || createDefaultYearData(activeYear);
  const financials = currentData.financials;
  const configuration = currentData.configuration;
  const transactions = currentData.transactions;
  
  let status = StatementStatus.DRAFT;
  if (currentData.isFinalized) {
    status = StatementStatus.FINALIZED;
  } else if (checkStatementReadiness(financials, configuration).ready) {
    status = StatementStatus.CONFIGURED;
  }

  // --- Actions ---

  const addNotification = (type: Notification['type'], title: string, message: string) => {
    const newNotif: Notification = {
      id: crypto.randomUUID(),
      type,
      title,
      message,
      isRead: false,
      timestamp: Date.now()
    };
    setNotifications(prev => [newNotif, ...prev]);
    setIsDirty(true);
  };

  const markNotificationRead = (id: string) => {
    setNotifications(prev => prev.map(n => n.id === id ? { ...n, isRead: true } : n));
    setIsDirty(true);
  };
  
  const clearNotifications = () => {
      setNotifications([]);
      setIsDirty(true);
  };

  const updateYearsData = (year: number, updater: (prev: YearlyData) => YearlyData) => {
    if (yearsData[year]?.isFinalized) {
      addNotification('ALERT', 'Modifica Negata', `Il rendiconto ${year} è finalizzato.`);
      return;
    }
    setYearsData(prev => ({
      ...prev,
      [year]: updater(prev[year] || createDefaultYearData(year))
    }));
    setIsDirty(true);
  };

  const updateFinancials = (data: Partial<FinancialState>) => {
    updateYearsData(activeYear, (prev) => ({
      ...prev,
      financials: { ...prev.financials, ...data }
    }));
  };

  const updateConfiguration = (data: Partial<AppConfiguration>) => {
    updateYearsData(activeYear, (prev) => ({
      ...prev,
      configuration: { ...prev.configuration, ...data }
    }));
  };

  const initializeYear = (assetBalances: Record<string, number>, carFund: number, profileData?: Partial<UserProfile>) => {
    updateYearsData(activeYear, (prev) => {
        let total = 0;
        Object.values(assetBalances).forEach(v => total += v);
        
        let newConfig = { ...prev.configuration, lastYearNetWorth: total + carFund };
        if (profileData) {
            newConfig.profile = { ...newConfig.profile, ...profileData } as UserProfile;
        }
        
        return {
            ...prev,
            financials: { 
                ...prev.financials, 
                assetBalances,
                carFundBalance: carFund
            },
            configuration: newConfig
        };
    });
    setIsFirstRun(false);
    setIsDirty(true);
    addNotification('MILESTONE', 'Configurazione Completata', `Anno ${activeYear} inizializzato.`);
  };

  const changeYear = (year: number) => {
    if (yearsData[year]) setActiveYear(year);
  };

  const createNewYear = (year: number) => {
    if (yearsData[year]) {
      setActiveYear(year);
      return;
    }
    const prevYear = year - 1;
    const prevData = yearsData[prevYear];
    let newYearData: YearlyData;

    if (prevData) {
      // Carry over balances
      const prevFin = prevData.financials;
      let totalPrev = prevFin.carFundBalance;
      Object.values(prevFin.assetBalances).forEach(v => totalPrev += v);

      newYearData = {
        financials: { ...prevFin }, // Copy balances
        configuration: {
          ...prevData.configuration,
          currentYear: year,
          lastYearNetWorth: totalPrev
        },
        transactions: [], 
        isFinalized: false
      };
      addNotification('TIP', 'Nuovo Anno Creato', `Dati ereditati dall'anno ${prevYear}.`);
    } else {
      newYearData = createDefaultYearData(year);
      addNotification('TIP', 'Anno Creato', `Anno ${year} creato.`);
    }

    setYearsData(prev => ({ ...prev, [year]: newYearData }));
    setActiveYear(year);
    setIsDirty(true);
  };

  const deleteYear = (year: number) => {
      // ... same as before
       if (yearsData[year + 1]) {
        addNotification('ALERT', 'Eliminazione Impossibile', `Esiste un anno successivo (${year + 1}).`);
        return;
      }
      if (Object.keys(yearsData).length <= 1) return;

      const confirmDelete = window.confirm(`Eliminare rendiconto ${year}?`);
      if (confirmDelete) {
        const newYears = { ...yearsData };
        delete newYears[year];
        setYearsData(newYears);
        setActiveYear(Number(Object.keys(newYears).sort((a,b)=> Number(b)-Number(a))[0]));
        setIsDirty(true);
      }
  };

  const finalizeYear = (year: number) => {
    if (!yearsData[year]) return;
    const readiness = checkStatementReadiness(yearsData[year].financials, yearsData[year].configuration);
    if (!readiness.ready) {
      addNotification('ALERT', 'Finalizzazione Fallita', `${readiness.reason}`);
      return;
    }
    const confirm = window.confirm(`Finalizzare anno ${year}?`);
    if (confirm) {
      setYearsData(prev => ({
        ...prev,
        [year]: { ...prev[year], isFinalized: true }
      }));
      setIsDirty(true);
      addNotification('MILESTONE', 'Anno Finalizzato', `Rendiconto ${year} chiuso.`);
    }
  };

  const addAuction = (auction: AuctionItem) => {
    setAuctions(prev => [...prev, auction]);
    setIsDirty(true);
  };

  const removeAuction = (id: string) => {
    setAuctions(prev => prev.filter(a => a.id !== id));
    setIsDirty(true);
  };

  return (
    <FinanceContext.Provider value={{ 
      sessionActive,
      isDirty,
      setDirty: setIsDirty,
      startSession,
      loadSession,
      endSession,
      exportSession,
      resetData: startSession,

      financials, 
      configuration,
      transactions,
      auctions, 
      activeYear,
      status,
      notifications,
      availableYears: Object.keys(yearsData).map(Number).sort((a, b) => b - a),
      
      changeYear,
      createNewYear,
      deleteYear,
      finalizeYear,
      updateFinancials, 
      updateConfiguration,
      addAuction, 
      removeAuction,
      initializeYear,
      
      isFirstRun,
      addNotification,
      markNotificationRead,
      clearNotifications
    }}>
      {children}
    </FinanceContext.Provider>
  );
};

export const useFinance = () => {
  const context = useContext(FinanceContext);
  if (!context) throw new Error('useFinance must be used within a FinanceProvider');
  return context;
};