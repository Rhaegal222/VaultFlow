import React, {
  createContext,
  useContext,
  useState,
  ReactNode,
  useCallback,
} from "react";
import {
  FinancialState,
  AuctionItem,
  Transaction,
  AppConfiguration,
  YearlyData,
  UserProfile,
  Notification,
  StatementStatus,
  ProtocolData,
  AssetType,
  SinkingFund,
  SubscriptionItem,
  FundSubItem,
} from "../types";
import { DEFAULT_CONFIG, DEFAULT_STRATEGIES } from "../constants";
import { checkStatementReadiness } from "../services/financeService";
import { useTranslation } from "react-i18next";

interface FinanceContextType {
  // Session State
  sessionActive: boolean;
  isDirty: boolean;
  viewMonth: number; // 0-11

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
  setViewMonth: (month: number) => void;
  changeYear: (year: number) => void;
  createNewYear: (year: number) => void;
  deleteYear: (year: number) => void;
  finalizeYear: (year: number) => void;
  updateFinancials: (data: Partial<FinancialState>) => void;
  updateConfiguration: (data: Partial<AppConfiguration>) => void;
  toggleTask: (taskId: string) => void;
  addAuction: (auction: AuctionItem) => void;
  removeAuction: (id: string) => void;
  initializeYear: (
    assetBalances: Record<string, number>,
    fundBalances: Record<string, number>,
    profileData?: Partial<UserProfile>
  ) => void;

  // Notification Actions
  addNotification: (
    type: Notification["type"],
    title: string,
    message: string
  ) => void;
  markNotificationRead: (id: string) => void;
  clearNotifications: () => void;

  // Localization
  switchLanguage: (lang: "it" | "en") => void;

  // Asset Transactions
  recordAssetTransaction: (
    assetId: string,
    amount: number,
    type: "DEPOSIT" | "WITHDRAW" | "SET" | "TRANSFER",
    description: string,
    targetAssetId?: string
  ) => void;
  updateAssetRate: (assetId: string, newRate: number) => void;

  isFirstRun: boolean;
}

const FinanceContext = createContext<FinanceContextType | undefined>(undefined);

interface FinanceProviderProps {
  children: ReactNode;
}

export const FinanceProvider: React.FC<FinanceProviderProps> = ({
  children,
}) => {
  const currentSystemYear = new Date().getFullYear();
  const currentSystemMonth = new Date().getMonth();
  const { i18n, t } = useTranslation();

  // Stateless Memory
  const [sessionActive, setSessionActive] = useState(false);
  const [isDirty, setIsDirty] = useState(false);

  const [activeYear, setActiveYear] = useState<number>(currentSystemYear);
  const [viewMonth, setViewMonth] = useState<number>(currentSystemMonth); // Default to current month
  const [yearsData, setYearsData] = useState<Record<number, YearlyData>>({});
  const [auctions, setAuctions] = useState<AuctionItem[]>([]);
  const [notifications, setNotifications] = useState<Notification[]>([]);
  const [isFirstRun, setIsFirstRun] = useState(true);

  // Helper to create default data (v2.0 structure)
  const createDefaultYearData = (
    year: number,
    defaults: Partial<YearlyData> = {}
  ): YearlyData => {
    return {
      financials: {
        assetBalances: {},
        fundBalances: {},
        monthlyTasks: {},
        ...defaults.financials,
      },
      configuration: {
        ...DEFAULT_CONFIG,
        currentYear: year,
        language: i18n.language as "it" | "en",
        ...defaults.configuration,
      },
      transactions: defaults.transactions || [],
      isFinalized: false,
    };
  };

  const startSession = useCallback(() => {
    const initialYear = createDefaultYearData(currentSystemYear);
    setYearsData({ [currentSystemYear]: initialYear });
    setActiveYear(currentSystemYear);
    setViewMonth(currentSystemMonth);
    setAuctions([]);
    setNotifications([
      {
        id: "welcome-fresh",
        type: "TIP",
        title: t("defaults.welcome_title"),
        message: t("defaults.welcome_msg"),
        isRead: false,
        timestamp: Date.now(),
      },
    ]);
    setIsFirstRun(true);
    setSessionActive(true);
    setIsDirty(false);
  }, [currentSystemYear, currentSystemMonth, i18n.language, t]);

  // --- Migration Engine ---
  const migrateLegacyData = (legacyData: any): Record<number, YearlyData> => {
    const newYearsData: Record<number, YearlyData> = {};
    Object.keys(legacyData.yearsData).forEach((key) => {
      const year = Number(key);
      const oldYear = legacyData.yearsData[year];
      let newYear: YearlyData = { ...oldYear };
      if (!newYear.financials.monthlyTasks)
        newYear.financials.monthlyTasks = {};
      // Migration V2.9: Ensure language exists
      if (!newYear.configuration.language)
        newYear.configuration.language = "it";
      // Migration V3.1: Ensure budgetCategories exists
      if (!newYear.configuration.profile?.lifestyle?.budgetCategories) {
        newYear.configuration = {
          ...newYear.configuration,
          profile: {
            ...newYear.configuration.profile,
            lifestyle: {
              ...newYear.configuration.profile?.lifestyle,
              budgetCategories: [],
              subscriptions:
                newYear.configuration.profile?.lifestyle?.subscriptions || [],
              dailyBudget:
                newYear.configuration.profile?.lifestyle?.dailyBudget || 0,
            },
          },
        };
      }
      // Migration V3.2.0: Strategy Engine
      if (!newYear.configuration.strategies) {
        newYear.configuration.strategies = DEFAULT_STRATEGIES;
        newYear.configuration.activeStrategyId = "inverse_atm";
      }
      newYearsData[year] = newYear;
    });
    return newYearsData;
  };

  const loadSession = useCallback(
    (data: any) => {
      try {
        const migratedYears = migrateLegacyData(data);
        setYearsData(migratedYears);
        setAuctions(data.auctions || []);
        setNotifications(data.notifications || []);
        setActiveYear(data.activeYear);

        // Restore Language
        const activeLang =
          migratedYears[data.activeYear]?.configuration.language || "it";
        i18n.changeLanguage(activeLang);

        setViewMonth(currentSystemMonth);
        setIsFirstRun(false);
        setSessionActive(true);
        setIsDirty(false);
      } catch (e) {
        console.error("Migration failed", e);
      }
    },
    [currentSystemMonth, i18n]
  );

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
        version: "2.9.0",
        timestamp: Date.now(),
      },
      activeYear,
      yearsData,
      auctions,
      notifications,
    };
  }, [activeYear, yearsData, auctions, notifications]);

  // Derived Accessors
  const currentData =
    yearsData[activeYear] || createDefaultYearData(activeYear);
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

  const switchLanguage = (lang: "it" | "en") => {
    i18n.changeLanguage(lang);
    updateConfiguration({ language: lang });
  };

  const addNotification = (
    type: Notification["type"],
    title: string,
    message: string
  ) => {
    const newNotif: Notification = {
      id: crypto.randomUUID(),
      type,
      title,
      message,
      isRead: false,
      timestamp: Date.now(),
    };
    setNotifications((prev) => [newNotif, ...prev]);
    setIsDirty(true);
  };

  const markNotificationRead = (id: string) => {
    setNotifications((prev) =>
      prev.map((n) => (n.id === id ? { ...n, isRead: true } : n))
    );
    setIsDirty(true);
  };

  const clearNotifications = () => {
    setNotifications([]);
    setIsDirty(true);
  };

  const updateYearsData = (
    year: number,
    updater: (prev: YearlyData) => YearlyData
  ) => {
    if (yearsData[year]?.isFinalized) {
      addNotification(
        "ALERT",
        "Modifica Negata",
        `Il rendiconto ${year} è finalizzato.`
      );
      return;
    }
    setYearsData((prev) => ({
      ...prev,
      [year]: updater(prev[year] || createDefaultYearData(year)),
    }));
    setIsDirty(true);
  };

  const updateFinancials = (data: Partial<FinancialState>) => {
    updateYearsData(activeYear, (prev) => ({
      ...prev,
      financials: { ...prev.financials, ...data },
    }));
  };

  const updateConfiguration = (data: Partial<AppConfiguration>) => {
    updateYearsData(activeYear, (prev) => ({
      ...prev,
      configuration: { ...prev.configuration, ...data },
    }));
  };

  const toggleTask = (taskId: string) => {
    // taskId is now expected to be "MonthIndex_StepID" from the service
    updateYearsData(activeYear, (prev) => {
      const currentTasks = prev.financials.monthlyTasks || {};
      return {
        ...prev,
        financials: {
          ...prev.financials,
          monthlyTasks: {
            ...currentTasks,
            [taskId]: !currentTasks[taskId],
          },
        },
      };
    });
  };

  const initializeYear = (
    assetBalances: Record<string, number>,
    fundBalances: Record<string, number>,
    profileData?: Partial<UserProfile>
  ) => {
    updateYearsData(activeYear, (prev) => {
      let total = 0;
      Object.values(assetBalances).forEach((v) => (total += v));
      Object.values(fundBalances).forEach((v) => (total += v));

      let newConfig = { ...prev.configuration, lastYearNetWorth: total };
      if (profileData) {
        newConfig.profile = {
          ...newConfig.profile,
          ...profileData,
        } as UserProfile;
      }

      return {
        ...prev,
        financials: {
          ...prev.financials,
          assetBalances,
          fundBalances,
          monthlyTasks: prev.financials.monthlyTasks || {},
        },
        configuration: newConfig,
      };
    });
    setIsFirstRun(false);
    setIsDirty(true);
    addNotification(
      "MILESTONE",
      "Configurazione Completata",
      `Anno ${activeYear} inizializzato.`
    );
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
    if (yearsData[prevYear] && !yearsData[prevYear].isFinalized) {
      addNotification(
        "ALERT",
        "Creazione Negata",
        `Devi finalizzare il rendiconto ${prevYear} prima di procedere al ${year}.`
      );
      return;
    }

    const prevData = yearsData[prevYear];
    let newYearData: YearlyData;

    if (prevData) {
      const prevFin = prevData.financials;
      let totalPrev = 0;
      if (prevFin.assetBalances)
        Object.values(prevFin.assetBalances).forEach(
          (v: number) => (totalPrev += v)
        );
      if (prevFin.fundBalances)
        Object.values(prevFin.fundBalances).forEach(
          (v: number) => (totalPrev += v)
        );

      newYearData = {
        financials: { ...prevFin, monthlyTasks: {} },
        configuration: {
          ...prevData.configuration,
          currentYear: year,
          lastYearNetWorth: totalPrev,
          language: prevData.configuration.language,
        },
        transactions: [],
        isFinalized: false,
      };
      addNotification(
        "TIP",
        "Nuovo Anno Creato",
        `Dati ereditati dall'anno ${prevYear}.`
      );
    } else {
      newYearData = createDefaultYearData(year);
      addNotification("TIP", "Anno Creato", `Anno ${year} creato.`);
    }

    setYearsData((prev) => ({ ...prev, [year]: newYearData }));
    setActiveYear(year);
    setIsDirty(true);
  };

  const deleteYear = (year: number) => {
    if (yearsData[year + 1]) {
      addNotification(
        "ALERT",
        "Eliminazione Impossibile",
        `Esiste un anno successivo (${
          year + 1
        }). Devi eliminare quello più recente prima.`
      );
      return;
    }
    const availableYears = Object.keys(yearsData);
    if (availableYears.length <= 1) {
      addNotification(
        "ALERT",
        "Azione Bloccata",
        'Non puoi eliminare l\'unico rendiconto attivo. Usa "Reset App" dal configuratore se vuoi ricominciare da zero.'
      );
      return;
    }
    const confirmDelete = window.confirm(
      `Sei sicuro di voler eliminare il rendiconto ${year}? Questa azione è irreversibile.`
    );
    if (confirmDelete) {
      setYearsData((prev) => {
        const newYears = { ...prev };
        delete newYears[year];
        const remainingYears = Object.keys(newYears)
          .map(Number)
          .sort((a, b) => b - a);
        if (remainingYears.length > 0) setActiveYear(remainingYears[0]);
        return newYears;
      });
      setIsDirty(true);
      addNotification(
        "MILESTONE",
        "Anno Eliminato",
        `Il rendiconto ${year} è stato rimosso.`
      );
    }
  };

  const finalizeYear = (year: number) => {
    if (!yearsData[year]) return;
    const readiness = checkStatementReadiness(
      yearsData[year].financials,
      yearsData[year].configuration
    );
    if (!readiness.ready) {
      addNotification("ALERT", "Finalizzazione Fallita", `${readiness.reason}`);
      return;
    }
    const confirm = window.confirm(
      `Finalizzare anno ${year}? Il rendiconto diventerà di sola lettura.`
    );
    if (confirm) {
      setYearsData((prev) => ({
        ...prev,
        [year]: { ...prev[year], isFinalized: true },
      }));
      setIsDirty(true);
      addNotification(
        "MILESTONE",
        "Anno Finalizzato",
        `Rendiconto ${year} chiuso con successo.`
      );
    }
  };

  const addAuction = (auction: AuctionItem) => {
    setAuctions((prev) => [...prev, auction]);
    setIsDirty(true);
  };

  const removeAuction = (id: string) => {
    setAuctions((prev) => prev.filter((a) => a.id !== id));
    setIsDirty(true);
  };

  // --- Asset Transaction Functions ---
  const recordAssetTransaction = (
    assetId: string, // Acts as Source for TRANSFER
    amount: number,
    type: "DEPOSIT" | "WITHDRAW" | "SET" | "TRANSFER",
    description: string,
    targetAssetId?: string // Required for TRANSFER
  ) => {
    updateYearsData(activeYear, (prev) => {
      const currentBalances = { ...prev.financials.assetBalances };
      const sourceBalance = currentBalances[assetId] || 0;

      let newSourceBalance = sourceBalance;
      let transactionAmount = amount;
      let transactionType: "INCOME" | "EXPENSE" | "TRANSFER" | "SET" = "INCOME";

      // Additional logic for TRANSFER
      if (type === "TRANSFER") {
        if (!targetAssetId) return prev; // Safety check
        const targetBalance = currentBalances[targetAssetId] || 0;

        currentBalances[assetId] =
          Math.round((sourceBalance - amount) * 100) / 100;
        currentBalances[targetAssetId] =
          Math.round((targetBalance + amount) * 100) / 100;

        transactionType = "TRANSFER";
      } else {
        // Existing Logic for DEPOSIT/WITHDRAW/SET
        if (type === "DEPOSIT") {
          newSourceBalance = Math.round((sourceBalance + amount) * 100) / 100;
          transactionAmount = amount;
          transactionType = "INCOME";
        } else if (type === "WITHDRAW") {
          newSourceBalance = Math.round((sourceBalance - amount) * 100) / 100;
          transactionAmount = -amount;
          transactionType = "EXPENSE";
        } else {
          // SET
          newSourceBalance = Math.round(amount * 100) / 100;
          transactionAmount = newSourceBalance - sourceBalance;
          transactionType = transactionAmount >= 0 ? "INCOME" : "EXPENSE";
          // If SET is essentially an adjustment, keep type as SET?
          // Previous code mapped SET to INCOME/EXPENSE. Let's keep that but maybe distinguish?
          // Actually type in Transaction is 'INCOME' | 'EXPENSE' | 'TRANSFER' | 'SET'.
          // Let's use SET if it's SET.
          transactionType = "SET";
        }
        currentBalances[assetId] = newSourceBalance;
      }

      const asset = prev.configuration.assets.find((a) => a.id === assetId);
      const targetAsset = targetAssetId
        ? prev.configuration.assets.find((a) => a.id === targetAssetId)
        : undefined;

      const newTransaction: Transaction = {
        id: crypto.randomUUID(),
        date: new Date().toISOString(),
        amount: Math.abs(amount), // For SET, amount is the target value, but transaction log usually wants Delta?
        // Wait, line 432: amount: Math.abs(transactionAmount).
        // For SET, transactionAmount was delta.
        // For TRANSFER, amount is amount.
        amount: type === "SET" ? Math.abs(transactionAmount) : Math.abs(amount),
        description:
          description ||
          (type === "DEPOSIT"
            ? "Deposito"
            : type === "WITHDRAW"
            ? "Prelievo"
            : type === "TRANSFER"
            ? "Giroconto"
            : "Rettifica saldo"),
        type: transactionType as any,
        category:
          type === "TRANSFER"
            ? `${asset?.name} → ${targetAsset?.name}`
            : asset?.name || "Asset",
        fromAssetId: type === "TRANSFER" ? assetId : undefined,
        toAssetId: type === "TRANSFER" ? targetAssetId : undefined,
      };

      return {
        ...prev,
        financials: {
          ...prev.financials,
          assetBalances: currentBalances,
        },
        transactions: [newTransaction, ...prev.transactions],
      };
    });

    // Notification logic
    let msg = description;
    if (type === "TRANSFER") msg = `Trasferiti ${amount}€`;
    addNotification("MILESTONE", t("assetModal.transaction_recorded"), msg);
  };

  const updateAssetRate = (assetId: string, newRate: number) => {
    updateYearsData(activeYear, (prev) => {
      const updatedAssets = prev.configuration.assets.map((a) => {
        if (a.id === assetId) {
          return {
            ...a,
            interestConfig: {
              ...a.interestConfig,
              annualRate: newRate,
              enabled: newRate > 0,
            },
          };
        }
        return a;
      });
      return {
        ...prev,
        configuration: {
          ...prev.configuration,
          assets: updatedAssets,
        },
      };
    });
    addNotification("TIP", t("assetModal.rate_updated"), `${newRate}%`);
  };

  return (
    <FinanceContext.Provider
      value={{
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
        viewMonth,
        status,
        notifications,
        availableYears: Object.keys(yearsData)
          .map(Number)
          .sort((a, b) => b - a),

        setViewMonth,
        changeYear,
        createNewYear,
        deleteYear,
        finalizeYear,
        updateFinancials,
        updateConfiguration,
        toggleTask,
        addAuction,
        removeAuction,
        initializeYear,

        isFirstRun,
        addNotification,
        markNotificationRead,
        clearNotifications,
        switchLanguage,
        recordAssetTransaction,
        updateAssetRate,
      }}
    >
      {children}
    </FinanceContext.Provider>
  );
};

export const useFinance = () => {
  const context = useContext(FinanceContext);
  if (!context)
    throw new Error("useFinance must be used within a FinanceProvider");
  return context;
};
