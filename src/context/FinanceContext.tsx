import React, {
  createContext,
  useContext,
  useState,
  useMemo,
  ReactNode,
  useCallback,
} from "react";
import {
  FinancialState,
  AuctionItem,
  Transaction,
  AppConfiguration,
  YearlyData,
  MonthlyData,
  StrategyStepProgress,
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
import {
  checkStatementReadiness,
  createEmptyMonth,
  calculateInitialBalances,
  applyMonthlyInterest,
  initializeYearMonths,
} from "../services/financeService";
import {
  applyRippleForward,
  updateMonthBalances,
  calculateGlobalBalances,
  calculateTransactionDeltas,
  roundToCents,
  BalanceDeltas,
} from "../services/finance/balanceEngine";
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
  currentYearData: YearlyData;
  /** Year-global cumulative balances */
  globalBalances: {
    funds: Record<string, number>;
    assets: Record<string, number>;
  };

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
  retroactiveIncomeSync: () => void;

  // Localization
  switchLanguage: (lang: "it" | "en") => void;

  // Asset Transactions
  recordAssetTransaction: (
    assetId: string,
    amount: number,
    type: "DEPOSIT" | "WITHDRAW" | "SET" | "TRANSFER",
    description: string,
    targetAssetId?: string,
    date?: string,
    categoryId?: string
  ) => void;
  updateAssetRate: (assetId: string, newRate: number) => void;
  deleteTransaction: (transactionId: string) => void;

  // CSV Import - Bulk transaction dispatch
  dispatchTransactions: (
    assetId: string,
    transactions: Transaction[],
    month?: number
  ) => void;

  isFirstRun: boolean;

  // Income Tracking
  markIncomeReceived: (
    incomeId: string,
    received: boolean,
    date?: string
  ) => void;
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

  const createDefaultYearData = (
    year: number,
    defaults: Partial<YearlyData> = {},
    initialBalances?: {
      assets: Record<string, number>;
      funds: Record<string, number>;
    }
  ): YearlyData => {
    const config: AppConfiguration = {
      ...DEFAULT_CONFIG,
      currentYear: year,
      language: i18n.language as "it" | "en",
      ...defaults.configuration,
    };

    const balances = initialBalances || { assets: {}, funds: {} };
    const months = defaults.months || initializeYearMonths(config, balances);

    return {
      configuration: config,
      months,
      isFinalized: false,
      globalBalances: defaults.globalBalances || {
        funds: { ...balances.funds },
        assets: { ...balances.assets },
      },
      // Legacy fields for backward compatibility
      financials: defaults.financials,
      transactions: defaults.transactions,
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

      // Migration V2.9: Ensure language exists
      if (!newYear.configuration.language)
        newYear.configuration.language = "it";
      // Migration V3.1: Ensure budgetCategories exists
      newYear.configuration = {
        ...newYear.configuration,
        profile: {
          ...newYear.configuration.profile,
          lifestyle: {
            ...newYear.configuration.profile?.lifestyle,
            budgetCategories: [],
            subscriptions:
              newYear.configuration.profile?.lifestyle?.subscriptions || [],
          },
        },
      };

      if (!newYear.configuration.strategies) {
        newYear.configuration.strategies = DEFAULT_STRATEGIES;
        newYear.configuration.activeStrategyId = "inverse_atm";
      }

      if (!newYear.months && newYear.financials) {
        const legacyBalances = {
          assets: newYear.financials.assetBalances || {},
          funds: newYear.financials.fundBalances || {},
        };

        // Initialize all months with carry-over
        newYear.months = {};
        for (let m = 0; m < 12; m++) {
          newYear.months[m] = createEmptyMonth(m, legacyBalances);

          // SSOT: Transactions stay at year level (newYear.transactions)
          // No longer copying to month level

          // Convert legacy monthlyTasks to strategyProgress for each month
          if (newYear.financials.monthlyTasks) {
            const monthPrefix = `${m}_`;
            const monthProgress: StrategyStepProgress[] = [];
            Object.entries(newYear.financials.monthlyTasks).forEach(
              ([key, isCompleted]) => {
                if (key.startsWith(monthPrefix)) {
                  const stepId = key.replace(monthPrefix, "");
                  monthProgress.push({
                    stepId,
                    isCompleted: Boolean(isCompleted),
                  });
                }
              }
            );
            if (monthProgress.length > 0) {
              newYear.months[m].strategyProgress = monthProgress;
            }
          }
        }
      }

      // Migration V3.4: Ensure globalBalances exists
      if (!newYear.globalBalances) {
        // Compute global balances from:
        // 1. Latest month's ending balances (if months exist)
        // 2. Legacy financials (as fallback)
        // 3. Fund currentBalance from configuration
        const fundBalances: Record<string, number> = {};
        const assetBalances: Record<string, number> = {};

        // Start with fund currentBalance from config (fallback)
        (newYear.configuration.sinkingFunds || []).forEach((fund: any) => {
          if (fund.currentBalance) {
            fundBalances[fund.id] = fund.currentBalance;
          }
        });

        // Override with legacy financials if available
        if (newYear.financials?.fundBalances) {
          Object.assign(fundBalances, newYear.financials.fundBalances);
        }
        if (newYear.financials?.assetBalances) {
          Object.assign(assetBalances, newYear.financials.assetBalances);
        }

        // Override with latest month's ending balances if available
        if (newYear.months) {
          // Find the latest month with data
          for (let m = 11; m >= 0; m--) {
            const monthData = newYear.months[m];
            if (monthData?.endingBalances) {
              if (monthData.endingBalances.funds) {
                Object.assign(fundBalances, monthData.endingBalances.funds);
              }
              if (monthData.endingBalances.assets) {
                Object.assign(assetBalances, monthData.endingBalances.assets);
              }
              break; // Use the latest month found
            }
          }
        }

        newYear.globalBalances = {
          funds: fundBalances,
          assets: assetBalances,
        };
      }

      newYearsData[year] = newYear;
    });
    return newYearsData;
  };

  const loadSession = useCallback(
    (data: any) => {
      try {
        const migratedYears = migrateLegacyData(data);

        // Migration: Add country field if missing (old files)
        Object.keys(migratedYears).forEach((year) => {
          if (!migratedYears[year].configuration.country) {
            migratedYears[year].configuration.country = "IT"; // Default to Italy
          }
          // Ensure debts array exists
          if (!migratedYears[year].configuration.debts) {
            migratedYears[year].configuration.debts = [];
          }
        });

        setYearsData(migratedYears);
        setAuctions(data.auctions || []);
        setNotifications(data.notifications || []);
        setActiveYear(data.activeYear);

        // Restore Language
        const activeLang =
          migratedYears[data.activeYear]?.configuration.language || "it";
        i18n.changeLanguage(activeLang);

        // Import dashboard layout if present
        if (data.dashboardLayout) {
          try {
            localStorage.setItem(
              "dashboard_layout",
              JSON.stringify(data.dashboardLayout)
            );
            console.log("Dashboard layout imported from session file");
          } catch (e) {
            console.warn("Failed to save dashboard layout to localStorage", e);
          }
        }

        // Import privacy mode if present
        if (data.privacyMode !== undefined) {
          try {
            sessionStorage.setItem("vf_privacy_mode", String(data.privacyMode));
            console.log(
              "Privacy mode imported from session file:",
              data.privacyMode
            );
          } catch (e) {
            console.warn("Failed to save privacy mode to sessionStorage", e);
          }
        }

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
    // Get dashboard layout from localStorage
    let dashboardLayout: Record<string, unknown> | undefined;
    try {
      const savedLayout = localStorage.getItem("dashboard_layout");
      if (savedLayout) {
        dashboardLayout = JSON.parse(savedLayout);
      }
    } catch (e) {
      console.warn("Failed to read dashboard layout from localStorage", e);
    }

    // Get privacy mode from sessionStorage
    let privacyMode: boolean | undefined;
    try {
      const savedPrivacy = sessionStorage.getItem("vf_privacy_mode");
      if (savedPrivacy !== null) {
        privacyMode = savedPrivacy === "true";
      }
    } catch (e) {
      console.warn("Failed to read privacy mode from sessionStorage", e);
    }

    return {
      meta: {
        version: "0.2.0-alpha",
        timestamp: Date.now(),
      },
      activeYear,
      yearsData,
      auctions,
      notifications,
      ...(dashboardLayout && { dashboardLayout }),
      ...(privacyMode !== undefined && { privacyMode }),
    };
  }, [activeYear, yearsData, auctions, notifications]);

  // Derived Accessors (SSOT: Month-aware)
  const currentData =
    yearsData[activeYear] || createDefaultYearData(activeYear);
  const currentMonthData =
    currentData.months?.[viewMonth] ||
    createEmptyMonth(viewMonth, { assets: {}, funds: {} });
  const configuration = currentData.configuration;

  // SSOT: financials is now a DERIVED value from currentMonthData.endingBalances
  const financials = useMemo<FinancialState>(
    () => ({
      assetBalances: currentMonthData.endingBalances?.assets || {},
      fundBalances: currentMonthData.endingBalances?.funds || {},
      monthlyTasks:
        currentMonthData.strategyProgress?.reduce((acc, sp) => {
          acc[`${viewMonth}_${sp.stepId}`] = sp.isCompleted;
          return acc;
        }, {} as Record<string, boolean>) || {},
    }),
    [currentMonthData, viewMonth]
  );

  const transactions = currentData.transactions || [];

  const isMonthFinalized = currentMonthData.status === "FINALIZED";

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
    if (isMonthFinalized) {
      addNotification("ALERT", "Modifica Negata", `Il mese è finalizzato.`);
      return;
    }

    updateYearsData(activeYear, (prev) => {
      const monthData = prev.months?.[viewMonth];
      if (!monthData) return prev;

      // Use balanceEngine for SSOT updates
      const updatedMonths = updateMonthBalances(prev.months, viewMonth, {
        assets: data.assetBalances,
        funds: data.fundBalances,
      });

      // SSOT: globalBalances derived from December's endingBalances
      const updatedGlobalBalances = calculateGlobalBalances(updatedMonths);

      return {
        ...prev,
        months: updatedMonths,
        globalBalances: updatedGlobalBalances,
      };
    });
  };

  const updateConfiguration = (data: Partial<AppConfiguration>) => {
    updateYearsData(activeYear, (prev) => ({
      ...prev,
      configuration: { ...prev.configuration, ...data },
    }));
  };

  /**
   * Mark an income source as received for the current month
   */
  const markIncomeReceived = (
    incomeId: string,
    received: boolean,
    date?: string
  ) => {
    const monthKey = `${activeYear}-${String(viewMonth + 1).padStart(2, "0")}`;
    const receiptDate = date || new Date().toISOString().slice(0, 10);

    updateYearsData(activeYear, (prev) => {
      // 1. Update Income Source Config (Persistent Record)
      const updatedIncomeSources = prev.configuration.incomeSources.map(
        (inc) => {
          if (inc.id === incomeId) {
            const currentReceipts = inc.monthlyReceipts || {};
            const updatedReceipts = { ...currentReceipts };

            if (received) {
              updatedReceipts[monthKey] = receiptDate;
            } else {
              delete updatedReceipts[monthKey];
            }

            return {
              ...inc,
              monthlyReceipts: updatedReceipts,
            };
          }
          return inc;
        }
      );

      // 2. Sync with Strategy Progress (Dashboard View)
      // Find all strategy steps linked to this income source
      const linkedStepIds = prev.configuration.strategies
        .flatMap((s) => s.steps)
        .filter((step) => step.flow.incomeSourceId === incomeId)
        .map((step) => step.id);

      const monthData = prev.months?.[viewMonth];
      let updatedProgress = monthData?.strategyProgress || [];

      if (linkedStepIds.length > 0 && monthData) {
        updatedProgress = [...updatedProgress];

        linkedStepIds.forEach((stepId) => {
          const existingIdx = updatedProgress.findIndex(
            (p) => p.stepId === stepId
          );

          if (existingIdx >= 0) {
            updatedProgress[existingIdx] = {
              ...updatedProgress[existingIdx],
              isCompleted: received,
              completedAt: received ? Date.now() : undefined,
            };
          } else if (received) {
            updatedProgress.push({
              stepId,
              isCompleted: true,
              completedAt: Date.now(),
            });
          }
        });
      }

      return {
        ...prev,
        configuration: {
          ...prev.configuration,
          incomeSources: updatedIncomeSources,
        },
        months: {
          ...prev.months,
          [viewMonth]: {
            ...monthData,
            strategyProgress: updatedProgress,
          },
        },
      };
    });
  };

  const toggleTask = (taskId: string) => {
    // Extract stepId (remove month prefix)
    const parts = taskId.split("_");
    const stepId = parts.length > 1 ? parts.slice(1).join("_") : taskId;

    // Check if month is finalized
    if (isMonthFinalized) {
      addNotification(
        "ALERT",
        "Modifica Negata",
        `Il mese è finalizzato. Non puoi modificare i task.`
      );
      return;
    }

    updateYearsData(activeYear, (prev) => {
      const monthData = prev.months?.[viewMonth];
      if (!monthData) return prev;

      const existingProgress = monthData.strategyProgress || [];
      const existingIndex = existingProgress.findIndex(
        (sp) => sp.stepId === stepId
      );

      let newProgress: StrategyStepProgress[];
      if (existingIndex >= 0) {
        // Toggle existing
        newProgress = existingProgress.map((sp, idx) =>
          idx === existingIndex
            ? {
                ...sp,
                isCompleted: !sp.isCompleted,
                completedAt: !sp.isCompleted ? Date.now() : undefined,
              }
            : sp
        );
      } else {
        // Add new completed step
        newProgress = [
          ...existingProgress,
          { stepId, isCompleted: true, completedAt: Date.now() },
        ];
      }

      return {
        ...prev,
        months: {
          ...prev.months,
          [viewMonth]: {
            ...monthData,
            strategyProgress: newProgress,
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

      // Update all months' endingBalances to reflect the new initial values
      const updatedMonths = { ...prev.months };
      Object.keys(updatedMonths).forEach((monthKey) => {
        const monthIndex = Number(monthKey);
        updatedMonths[monthIndex] = {
          ...updatedMonths[monthIndex],
          endingBalances: {
            assets: { ...assetBalances },
            funds: { ...fundBalances },
          },
        };
      });

      // Also update globalBalances for consistency
      const updatedGlobalBalances = {
        assets: { ...assetBalances },
        funds: { ...fundBalances },
      };

      return {
        ...prev,
        months: updatedMonths,
        globalBalances: updatedGlobalBalances,
        configuration: newConfig,
        // LEGACY: kept for backward compatibility with old file imports
        financials: {
          ...prev.financials,
          assetBalances,
          fundBalances,
          monthlyTasks: prev.financials?.monthlyTasks || {},
        },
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
      const decemberData = prevData.months?.[11];
      const carryOverBalances = decemberData
        ? {
            assets: { ...decemberData.endingBalances.assets },
            funds: { ...decemberData.endingBalances.funds },
          }
        : { assets: {}, funds: {} };

      let totalPrev = 0;
      Object.values(carryOverBalances.assets).forEach(
        (v: number) => (totalPrev += v)
      );
      Object.values(carryOverBalances.funds).forEach(
        (v: number) => (totalPrev += v)
      );

      const newConfig: AppConfiguration = {
        ...prevData.configuration,
        currentYear: year,
        lastYearNetWorth: totalPrev,
        language: prevData.configuration.language,
      };

      newYearData = {
        configuration: newConfig,
        months: initializeYearMonths(newConfig, carryOverBalances),
        isFinalized: false,
        globalBalances: {
          funds: { ...carryOverBalances.funds },
          assets: { ...carryOverBalances.assets },
        },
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

  const deleteTransaction = (transactionId: string) => {
    // 1. Find Transaction
    const allTransactions = yearsData[activeYear]?.transactions || [];
    const transaction = allTransactions.find((tx) => tx.id === transactionId);

    if (!transaction) {
      addNotification("ALERT", "Errore", "Transazione non trovata.");
      return;
    }

    if (isMonthFinalized) {
      addNotification("ALERT", "Modifica Negata", "Mese finalizzato.");
      return;
    }

    // 2. Handle Reversal Logic based on Type
    updateYearsData(activeYear, (prev) => {
      // Create cleaner logic for balance reversal
      const monthIndex = new Date(transaction.date).getMonth();
      const monthData = prev.months?.[monthIndex] || prev.months?.[viewMonth];

      if (!monthData) return prev; // Should not happen

      // We need to calculate the inverse operation to revert the effect
      let assetUpdates: Record<string, number> = {};

      if (transaction.type === "TRANSFER") {
        // Revert Transfer:
        // Original: Source - Amount, Dest + Amount
        // Reversal: Source + Amount, Dest - Amount

        if (transaction.fromAssetId && transaction.toAssetId) {
          // Add back to Source
          assetUpdates[transaction.fromAssetId] =
            (monthData.endingBalances.assets[transaction.fromAssetId] || 0) +
            transaction.amount;

          // Subtract from Dest
          assetUpdates[transaction.toAssetId] =
            (monthData.endingBalances.assets[transaction.toAssetId] || 0) -
            transaction.amount;
        }
      } else if (transaction.type === "SET") {
        // Revert SET (Balance Adjustment)
        // If it has fromAssetId -> It was a negative adjustment (Asset decreased) -> Revert by ADDING
        if (transaction.fromAssetId) {
          assetUpdates[transaction.fromAssetId] =
            (monthData.endingBalances.assets[transaction.fromAssetId] || 0) +
            transaction.amount;
        }
        // If it has toAssetId -> It was a positive adjustment (Asset increased) -> Revert by SUBTRACTING
        else if (transaction.toAssetId) {
          assetUpdates[transaction.toAssetId] =
            (monthData.endingBalances.assets[transaction.toAssetId] || 0) -
            transaction.amount;
        }
      } else {
        // Placeholder for future delete logic for INCOME/EXPENSE
        // Currently blocked by UI, but good to have safety here
        addNotification(
          "ALERT",
          "Azione non supportata",
          "Eliminazione supportata solo per Giroconti."
        );
        return prev;
      }

      // 3. Apply Balance Updates
      const updatedMonths = updateMonthBalances(
        prev.months,
        monthIndex, // Update from the transaction month onwards
        { assets: assetUpdates }
      );

      // 4. Remove Transaction from List (Filter out)
      const updatedTransactions = (prev.transactions || []).filter(
        (tx) => tx.id !== transactionId
      );

      // Re-calculate global balances
      const updatedGlobalBalances = calculateGlobalBalances(updatedMonths);

      return {
        ...prev,
        transactions: updatedTransactions,
        months: updatedMonths,
        globalBalances: updatedGlobalBalances,
      };
    });

    addNotification(
      "MILESTONE",
      "Transazione Eliminata",
      "L'operazione è stata annullata e i saldi ripristinati."
    );
  };
  const recordAssetTransaction = (
    assetId: string, // Acts as Source for TRANSFER
    amount: number,
    type: "DEPOSIT" | "WITHDRAW" | "SET" | "TRANSFER",
    description: string,
    targetAssetId?: string, // Required for TRANSFER
    date?: string, // Optional: ISO String
    categoryId?: string // Optional: Category ID
  ) => {
    updateYearsData(activeYear, (prev) => {
      const monthData = prev.months?.[viewMonth];
      if (!monthData) return prev;

      // SSOT: Read current balances from month's endingBalances
      const sourceBalance = monthData.endingBalances.assets[assetId] || 0;
      const targetBalance = targetAssetId
        ? monthData.endingBalances.assets[targetAssetId] || 0
        : 0;

      // Calculate new balances using balanceEngine utility
      const { assetDeltas, newBalances } = calculateTransactionDeltas(
        type,
        amount,
        assetId,
        sourceBalance,
        targetAssetId,
        targetBalance
      );

      // Skip if no changes (e.g., missing targetAssetId for TRANSFER)
      if (Object.keys(assetDeltas).length === 0) return prev;

      // Use balanceEngine for SSOT ripple forward
      const updatedMonths = updateMonthBalances(prev.months, viewMonth, {
        assets: newBalances,
      });

      // SSOT: globalBalances derived from December's endingBalances
      const updatedGlobalBalances = calculateGlobalBalances(updatedMonths);

      // Determine transaction type for record
      let transactionType: "INCOME" | "EXPENSE" | "TRANSFER" | "SET" = "INCOME";
      let transactionAmount = amount;
      if (type === "TRANSFER") {
        transactionType = "TRANSFER";
      } else if (type === "WITHDRAW") {
        transactionType = "EXPENSE";
        transactionAmount = -amount;
      } else if (type === "SET") {
        transactionType = "SET";
        transactionAmount = newBalances[assetId] - sourceBalance;
      }

      const asset = prev.configuration.assets.find((a) => a.id === assetId);
      const targetAsset = targetAssetId
        ? prev.configuration.assets.find((a) => a.id === targetAssetId)
        : undefined;

      const newTransaction: Transaction = {
        id: crypto.randomUUID(),
        date: date || new Date().toISOString(),
        importSource: "MANUAL",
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
        type: transactionType,
        category:
          categoryId ||
          (type === "TRANSFER"
            ? `${asset?.name} → ${targetAsset?.name}`
            : asset?.name || "Asset"),
        categoryId: categoryId,
        fromAssetId:
          type === "TRANSFER"
            ? assetId
            : type === "WITHDRAW"
            ? assetId
            : type === "SET" && transactionAmount < 0
            ? assetId
            : undefined,
        toAssetId:
          type === "TRANSFER"
            ? targetAssetId
            : type === "DEPOSIT"
            ? assetId
            : type === "SET" && transactionAmount > 0
            ? assetId
            : undefined,
      };

      // AUTO-MATCH INCOME LOGIC (Manual Entry)
      const updatedIncomeSources = [...prev.configuration.incomeSources];
      const updatedStrategyProgressMap: Record<number, StrategyStepProgress[]> =
        {};
      let hasIncomeUpdates = false;

      if (transactionType === "INCOME") {
        const matchIndex = updatedIncomeSources.findIndex((inc) => {
          // Validity Check (Shifted Payment)
          const txDateObj = new Date(newTransaction.date);
          txDateObj.setMonth(txDateObj.getMonth() - 1);
          const effYear = txDateObj.getFullYear();
          const effMonth = txDateObj.getMonth() + 1;
          const effStr = `${effYear}-${String(effMonth).padStart(2, "0")}-01`;

          if (inc.startDate && effStr < inc.startDate.slice(0, 7) + "-01")
            return false;
          if (inc.endDate && effStr > inc.endDate.slice(0, 7) + "-01")
            return false;

          const labelMatch =
            newTransaction.description
              .toLowerCase()
              .includes(inc.label.toLowerCase()) ||
            newTransaction.category === inc.label;
          const keywordMatch = inc.keywords?.some((k) =>
            newTransaction.description.toLowerCase().includes(k.toLowerCase())
          );
          return labelMatch || keywordMatch;
        });

        if (matchIndex >= 0) {
          const inc = updatedIncomeSources[matchIndex];
          const txDate = new Date(newTransaction.date);
          const txMonthIndex = txDate.getMonth();
          const monthKey = `${activeYear}-${String(txMonthIndex + 1).padStart(
            2,
            "0"
          )}`;

          // Accumulate Real Amount
          const currentAmount = inc.monthlyAmounts?.[monthKey] || 0;
          const newAmount = currentAmount + newTransaction.amount;

          updatedIncomeSources[matchIndex] = {
            ...inc,
            monthlyAmounts: {
              ...(inc.monthlyAmounts || {}),
              [monthKey]: newAmount,
            },
          };
          hasIncomeUpdates = true;
          const updatedInc = updatedIncomeSources[matchIndex];

          // If not already received for this month, mark it
          if (!updatedInc.monthlyReceipts?.[monthKey]) {
            const newReceipts = {
              ...(updatedInc.monthlyReceipts || {}),
              [monthKey]: newTransaction.date.slice(0, 10),
            };
            updatedIncomeSources[matchIndex] = {
              ...updatedInc,
              monthlyReceipts: newReceipts,
            };

            // Sync Strategy for the transaction month
            const linkedStepIds = prev.configuration.strategies
              .flatMap((s) => s.steps)
              .filter((step) => step.flow.incomeSourceId === inc.id)
              .map((step) => step.id);

            if (linkedStepIds.length > 0) {
              if (!updatedStrategyProgressMap[txMonthIndex]) {
                updatedStrategyProgressMap[txMonthIndex] = [
                  ...(prev.months[txMonthIndex]?.strategyProgress || []),
                ];
              }
              const progList = updatedStrategyProgressMap[txMonthIndex];
              linkedStepIds.forEach((stepId) => {
                const idx = progList.findIndex((p) => p.stepId === stepId);
                if (idx >= 0) {
                  progList[idx] = {
                    ...progList[idx],
                    isCompleted: true,
                    completedAt: Date.now(),
                  };
                } else {
                  progList.push({
                    stepId,
                    isCompleted: true,
                    completedAt: Date.now(),
                  });
                }
              });
            }
          }
        }
      }

      // Apply Strategy Updates to Months
      let finalMonths = updatedMonths;
      if (
        hasIncomeUpdates &&
        Object.keys(updatedStrategyProgressMap).length > 0
      ) {
        finalMonths = { ...updatedMonths };
        Object.entries(updatedStrategyProgressMap).forEach(([mIdx, prog]) => {
          const m = Number(mIdx);
          if (finalMonths[m]) {
            finalMonths[m] = { ...finalMonths[m], strategyProgress: prog };
          }
        });
      }

      return {
        ...prev,
        months: finalMonths,
        globalBalances: updatedGlobalBalances,
        transactions: [newTransaction, ...(prev.transactions || [])],
        configuration: {
          ...prev.configuration,
          incomeSources: updatedIncomeSources,
        },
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

  /**
   * Dispatch bulk transactions from CSV import
   * Updates the target month's ending balances, propagates to future months, and stores transactions
   * SSOT: Uses balanceEngine for ripple-forward propagation
   */
  const dispatchTransactions = (
    assetId: string,
    importedTransactions: Transaction[],
    targetMonth?: number
  ) => {
    const month = targetMonth ?? viewMonth;

    updateYearsData(activeYear, (prev) => {
      // Prepare for Auto-Match updates
      const updatedIncomeSources = [...prev.configuration.incomeSources];
      const updatedStrategyProgressMap: Record<number, StrategyStepProgress[]> =
        {};
      let hasIncomeUpdates = false;

      // Calculate net balance change per asset and process transactions
      let netChange = 0;
      const processedTransactions = importedTransactions.map((tx) => {
        if (tx.type === "INCOME") {
          netChange += tx.amount;

          // --- AUTO-MATCH LOGIC ---
          const matchIndex = updatedIncomeSources.findIndex((inc) => {
            // Validity Check (Shifted Payment)
            const txDateObj = new Date(tx.date);
            txDateObj.setMonth(txDateObj.getMonth() - 1);
            const effYear = txDateObj.getFullYear();
            const effMonth = txDateObj.getMonth() + 1;
            const effStr = `${effYear}-${String(effMonth).padStart(2, "0")}-01`;

            if (inc.startDate && effStr < inc.startDate.slice(0, 7) + "-01")
              return false;
            // Note: endDate check relaxed to allow payment in M+1
            if (inc.endDate && effStr > inc.endDate.slice(0, 7) + "-01")
              return false;

            const labelMatch =
              tx.description.toLowerCase().includes(inc.label.toLowerCase()) ||
              tx.category === inc.label;
            const keywordMatch = inc.keywords?.some((k) =>
              tx.description.toLowerCase().includes(k.toLowerCase())
            );
            return labelMatch || keywordMatch;
          });

          if (matchIndex >= 0) {
            const inc = updatedIncomeSources[matchIndex];
            const txDate = new Date(tx.date);
            const txMonthIndex = txDate.getMonth();
            const monthKey = `${activeYear}-${String(txMonthIndex + 1).padStart(
              2,
              "0"
            )}`;

            // Accumulate Real Amount
            const currentAmount = inc.monthlyAmounts?.[monthKey] || 0;
            const newAmount = currentAmount + tx.amount;

            updatedIncomeSources[matchIndex] = {
              ...inc,
              monthlyAmounts: {
                ...(inc.monthlyAmounts || {}),
                [monthKey]: newAmount,
              },
            };
            hasIncomeUpdates = true;
            const updatedInc = updatedIncomeSources[matchIndex];

            // If not already received for this month, mark it
            if (!updatedInc.monthlyReceipts?.[monthKey]) {
              const newReceipts = {
                ...(updatedInc.monthlyReceipts || {}),
                [monthKey]: tx.date.slice(0, 10),
              };
              updatedIncomeSources[matchIndex] = {
                ...updatedInc,
                monthlyReceipts: newReceipts,
              };

              // Sync Strategy for the transaction month
              const linkedStepIds = prev.configuration.strategies
                .flatMap((s) => s.steps)
                .filter((step) => step.flow.incomeSourceId === inc.id)
                .map((step) => step.id);

              if (linkedStepIds.length > 0) {
                // Initialize progress map for this month if needed
                if (!updatedStrategyProgressMap[txMonthIndex]) {
                  updatedStrategyProgressMap[txMonthIndex] = [
                    ...(prev.months[txMonthIndex]?.strategyProgress || []),
                  ];
                }
                const progList = updatedStrategyProgressMap[txMonthIndex];

                linkedStepIds.forEach((stepId) => {
                  const idx = progList.findIndex((p) => p.stepId === stepId);
                  if (idx >= 0) {
                    progList[idx] = {
                      ...progList[idx],
                      isCompleted: true,
                      completedAt: Date.now(),
                    };
                  } else {
                    progList.push({
                      stepId,
                      isCompleted: true,
                      completedAt: Date.now(),
                    });
                  }
                });
              }
            }
          }
        } else if (tx.type === "EXPENSE") {
          netChange -= tx.amount;
        }

        return {
          ...tx,
          category: tx.categoryId || "Uncategorized",
          importSource: tx.importSource || "CSV",
          toAssetId: tx.type === "INCOME" ? assetId : tx.toAssetId,
          fromAssetId: tx.type === "EXPENSE" ? assetId : tx.fromAssetId,
        };
      });

      // Get or create the month
      const currentMonth =
        prev.months[month] ||
        createEmptyMonth(
          month,
          prev.globalBalances || { assets: {}, funds: {} }
        );

      const currentBalance =
        currentMonth.endingBalances?.assets?.[assetId] || 0;
      const newBalance = roundToCents(currentBalance + netChange);

      // SSOT: Use balanceEngine for ripple-forward propagation
      // We apply balance updates to the TARGET month (usually current viewMonth)
      let updatedMonths = updateMonthBalances(prev.months, month, {
        assets: { [assetId]: newBalance },
      });

      // Apply Strategy Progress updates if any
      if (Object.keys(updatedStrategyProgressMap).length > 0) {
        // We merged logic above, now inject into updatedMonths
        Object.entries(updatedStrategyProgressMap).forEach(([mIdx, prog]) => {
          const m = Number(mIdx);
          // Ensure month exists (it should if initialized)
          if (updatedMonths[m]) {
            updatedMonths[m] = { ...updatedMonths[m], strategyProgress: prog };
          }
        });
      }

      // SSOT: globalBalances derived from December's endingBalances
      const updatedGlobalBalances = calculateGlobalBalances(updatedMonths);

      return {
        ...prev,
        months: updatedMonths,
        globalBalances: updatedGlobalBalances,
        transactions: [...(prev.transactions || []), ...processedTransactions],
        configuration: {
          ...prev.configuration,
          incomeSources: updatedIncomeSources,
        },
      };
    });

    setIsDirty(true);
    addNotification(
      "MILESTONE",
      t("transactions.import_success", "Import Completato"),
      `${importedTransactions.length} ${t(
        "transactions.imported",
        "transazioni importate"
      )}`
    );
  };

  /**
   * Retroactively sync all transactions for the active year with Income Sources
   */
  const retroactiveIncomeSync = () => {
    updateYearsData(activeYear, (prev) => {
      const transactions = prev.transactions || [];
      // Prepare for Auto-Match updates (RESET data first to avoid accumulation)
      const updatedIncomeSources = prev.configuration.incomeSources.map(
        (inc) => ({
          ...inc,
          // Keep config but reset tracking data for re-sync
          monthlyReceipts: {},
          monthlyAmoucnts: {},
        })
      );

      const updatedStrategyProgressMap: Record<number, StrategyStepProgress[]> =
        {};
      let hasIncomeUpdates = false;

      transactions.forEach((tx) => {
        if (tx.type !== "INCOME") return;

        // Auto-Match logic (duplicated from dispatch for safety)
        const matchIndex = updatedIncomeSources.findIndex((inc) => {
          // Validity Check (Shifted Payment)
          const txDateObj = new Date(tx.date);
          txDateObj.setMonth(txDateObj.getMonth() - 1);
          const effYear = txDateObj.getFullYear();
          const effMonth = txDateObj.getMonth() + 1;
          const effStr = `${effYear}-${String(effMonth).padStart(2, "0")}-01`;

          if (inc.startDate && effStr < inc.startDate.slice(0, 7) + "-01")
            return false;
          if (inc.endDate && effStr > inc.endDate.slice(0, 7) + "-01")
            return false;

          const labelMatch =
            tx.description.toLowerCase().includes(inc.label.toLowerCase()) ||
            tx.category === inc.label;
          const keywordMatch = inc.keywords?.some((k) =>
            tx.description.toLowerCase().includes(k.toLowerCase())
          );
          return labelMatch || keywordMatch;
        });

        if (matchIndex >= 0) {
          const inc = updatedIncomeSources[matchIndex];
          const txDate = new Date(tx.date);
          const txMonthIndex = txDate.getMonth();
          const monthKey = `${activeYear}-${String(txMonthIndex + 1).padStart(
            2,
            "0"
          )}`;

          // Accumulate Real Amount (Sync)
          const currentAmount = inc.monthlyAmounts?.[monthKey] || 0;
          const newAmount = currentAmount + tx.amount;

          updatedIncomeSources[matchIndex] = {
            ...inc,
            monthlyAmounts: {
              ...(inc.monthlyAmounts || {}),
              [monthKey]: newAmount,
            },
          };
          hasIncomeUpdates = true;
          const updatedInc = updatedIncomeSources[matchIndex];

          // Only fill missing data (Safe Mode - but we updated amounts above)
          if (!updatedInc.monthlyReceipts?.[monthKey]) {
            const newReceipts = {
              ...(updatedInc.monthlyReceipts || {}),
              [monthKey]: tx.date.slice(0, 10),
            };
            updatedIncomeSources[matchIndex] = {
              ...updatedInc,
              monthlyReceipts: newReceipts,
            };

            // Sync Strategy
            const linkedStepIds = prev.configuration.strategies
              .flatMap((s) => s.steps)
              .filter((step) => step.flow.incomeSourceId === inc.id)
              .map((step) => step.id);

            if (linkedStepIds.length > 0) {
              if (!updatedStrategyProgressMap[txMonthIndex]) {
                updatedStrategyProgressMap[txMonthIndex] = [
                  ...(prev.months[txMonthIndex]?.strategyProgress || []),
                ];
              }
              const progList = updatedStrategyProgressMap[txMonthIndex];
              linkedStepIds.forEach((stepId) => {
                const idx = progList.findIndex((p) => p.stepId === stepId);
                if (idx >= 0) {
                  progList[idx] = {
                    ...progList[idx],
                    isCompleted: true,
                    completedAt: Date.now(),
                  };
                } else {
                  progList.push({
                    stepId,
                    isCompleted: true,
                    completedAt: Date.now(),
                  });
                }
              });
            }
          }
        }
      });

      if (!hasIncomeUpdates) return prev;

      // Apply Updates
      let updatedMonths = prev.months;
      if (Object.keys(updatedStrategyProgressMap).length > 0) {
        updatedMonths = { ...prev.months };
        Object.entries(updatedStrategyProgressMap).forEach(([mIdx, prog]) => {
          const m = Number(mIdx);
          // Ensure month exists (create if missing to capture strategy update)
          const existingMonth =
            updatedMonths[m] ||
            createEmptyMonth(
              m,
              prev.globalBalances || { assets: {}, funds: {} }
            );
          updatedMonths[m] = { ...existingMonth, strategyProgress: prog };
        });
      }

      return {
        ...prev,
        months: updatedMonths,
        configuration: {
          ...prev.configuration,
          incomeSources: updatedIncomeSources,
        },
      };
    });

    addNotification(
      "MILESTONE",
      t("income.sync_success", "Sincronizzazione Completata"),
      t(
        "income.sync_desc",
        "Le entrate sono state aggiornate in base allo storico."
      )
    );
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
        globalBalances: currentData.globalBalances || { funds: {}, assets: {} },
        availableYears: Object.keys(yearsData)
          .map(Number)
          .sort((a, b) => b - a),
        currentYearData: currentData,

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
        deleteTransaction,
        dispatchTransactions,
        markIncomeReceived,
        retroactiveIncomeSync,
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
