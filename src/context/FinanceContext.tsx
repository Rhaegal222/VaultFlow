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

  // CSV Import - Bulk transaction dispatch
  dispatchTransactions: (
    assetId: string,
    transactions: Transaction[],
    month?: number
  ) => void;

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

          // Put legacy transactions in the current system month
          if (m === currentSystemMonth && newYear.transactions) {
            newYear.months[m].transactions = [...newYear.transactions];
          }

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
    };
  }, [activeYear, yearsData, auctions, notifications]);

  // Derived Accessors (V3.3.0: Month-aware)
  const currentData =
    yearsData[activeYear] || createDefaultYearData(activeYear);
  const currentMonthData =
    currentData.months?.[viewMonth] ||
    createEmptyMonth(viewMonth, { assets: {}, funds: {} });
  const configuration = currentData.configuration;

  const financials: FinancialState = {
    assetBalances: currentMonthData.endingBalances?.assets || {},
    fundBalances: currentMonthData.endingBalances?.funds || {},
    monthlyTasks:
      currentMonthData.strategyProgress?.reduce((acc, sp) => {
        acc[`${viewMonth}_${sp.stepId}`] = sp.isCompleted;
        return acc;
      }, {} as Record<string, boolean>) || {},
  };

  const transactions = currentMonthData.transactions || [];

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

      // 1. Calculate Deltas to propagate
      const fundDeltas: Record<string, number> = {};
      if (data.fundBalances) {
        Object.entries(data.fundBalances).forEach(([id, newVal]) => {
          const oldVal = monthData.endingBalances.funds[id] || 0;
          fundDeltas[id] = newVal - oldVal;
        });
      }

      const assetDeltas: Record<string, number> = {};
      if (data.assetBalances) {
        Object.entries(data.assetBalances).forEach(([id, newVal]) => {
          const oldVal = monthData.endingBalances.assets[id] || 0;
          assetDeltas[id] = newVal - oldVal;
        });
      }

      // 2. Prepare updated months map
      const updatedMonths = { ...prev.months };

      // 3. Update Current Month
      updatedMonths[viewMonth] = {
        ...monthData,
        endingBalances: {
          assets: {
            ...monthData.endingBalances.assets,
            ...data.assetBalances,
          },
          funds: {
            ...monthData.endingBalances.funds,
            ...data.fundBalances,
          },
        },
      };

      // 4. Ripple Forward
      for (let m = viewMonth + 1; m < 12; m++) {
        const futureMonth = updatedMonths[m];
        if (futureMonth) {
          const newFunds = { ...futureMonth.endingBalances.funds };
          Object.entries(fundDeltas).forEach(([id, delta]) => {
            if (delta !== 0) {
              newFunds[id] =
                Math.round(((newFunds[id] || 0) + delta) * 100) / 100;
            }
          });

          const newAssets = { ...futureMonth.endingBalances.assets };
          Object.entries(assetDeltas).forEach(([id, delta]) => {
            if (delta !== 0) {
              newAssets[id] =
                Math.round(((newAssets[id] || 0) + delta) * 100) / 100;
            }
          });

          updatedMonths[m] = {
            ...futureMonth,
            endingBalances: {
              ...futureMonth.endingBalances,
              funds: newFunds,
              assets: newAssets,
            },
          };
        }
      }

      // 5. Update Global Balances
      const updatedGlobalBalances = {
        funds: {
          ...(prev.globalBalances?.funds || {}),
          ...data.fundBalances, // Current view logic updates global to latest "seen" state?
          // Actually global should probably match the LATEST month?
          // But for now, let's keep it syncing with active interaction
        },
        assets: {
          ...(prev.globalBalances?.assets || {}),
          ...data.assetBalances,
        },
      };

      // If we rippled to the end, maybe we should update global with December's values?
      // For simplicity, let's trust the "latest interaction" updates global.

      return {
        ...prev,
        months: updatedMonths,
        globalBalances: updatedGlobalBalances,
      };
    }); // End updateYearsData
  };

  const updateConfiguration = (data: Partial<AppConfiguration>) => {
    updateYearsData(activeYear, (prev) => ({
      ...prev,
      configuration: { ...prev.configuration, ...data },
    }));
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

  // --- Asset Transaction Functions ---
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
      const currentBalances = { ...prev.financials.assetBalances };
      const sourceBalance = currentBalances[assetId] || 0;

      let newSourceBalance = sourceBalance;
      let transactionAmount = amount;
      let transactionType: "INCOME" | "EXPENSE" | "TRANSFER" | "SET" = "INCOME";

      const assetDeltas: Record<string, number> = {};

      // Calculate new balances and deltas
      if (type === "TRANSFER") {
        if (!targetAssetId) return prev; // Safety check
        const targetBalance = currentBalances[targetAssetId] || 0;

        const newSource = Math.round((sourceBalance - amount) * 100) / 100;
        const newTarget = Math.round((targetBalance + amount) * 100) / 100;

        currentBalances[assetId] = newSource;
        currentBalances[targetAssetId] = newTarget;

        assetDeltas[assetId] = newSource - sourceBalance;
        assetDeltas[targetAssetId] = newTarget - targetBalance;

        transactionType = "TRANSFER";
      } else {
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
          // Use SET type for record if it's a manual override
          transactionType = "SET";
        }
        currentBalances[assetId] = newSourceBalance;
        assetDeltas[assetId] = newSourceBalance - sourceBalance;
      }

      // Ripple Forward
      const updatedMonths = { ...prev.months };
      for (let m = viewMonth + 1; m < 12; m++) {
        const futureMonth = updatedMonths[m];
        if (futureMonth) {
          const newAssets = { ...futureMonth.endingBalances.assets };
          Object.entries(assetDeltas).forEach(([id, delta]) => {
            if (delta !== 0) {
              newAssets[id] =
                Math.round(((newAssets[id] || 0) + delta) * 100) / 100;
            }
          });
          updatedMonths[m] = {
            ...futureMonth,
            endingBalances: {
              ...futureMonth.endingBalances,
              assets: newAssets,
            },
          };
        }
      }

      // Update Global Balances with latest
      const updatedGlobalBalances = {
        ...prev.globalBalances,
        assets: {
          ...(prev.globalBalances?.assets || {}),
          ...currentBalances,
        },
      };

      const asset = prev.configuration.assets.find((a) => a.id === assetId);
      const targetAsset = targetAssetId
        ? prev.configuration.assets.find((a) => a.id === targetAssetId)
        : undefined;

      const newTransaction: Transaction = {
        id: crypto.randomUUID(),
        date: date || new Date().toISOString(),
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
          categoryId ||
          (type === "TRANSFER"
            ? `${asset?.name} → ${targetAsset?.name}`
            : asset?.name || "Asset"),
        categoryId: categoryId, // Persist categoryId
        fromAssetId: type === "TRANSFER" ? assetId : undefined,
        toAssetId: type === "TRANSFER" ? targetAssetId : undefined,
      };

      // Update current month snapshot in months map as well
      updatedMonths[viewMonth] = {
        ...prev.months?.[viewMonth],
        endingBalances: {
          ...prev.months?.[viewMonth].endingBalances,
          assets: currentBalances,
        },
        // We might want to append transaction here too if we store transactions per month
        transactions: [
          newTransaction,
          ...(prev.months?.[viewMonth].transactions || []),
        ],
      };

      return {
        ...prev,
        months: updatedMonths,
        globalBalances: updatedGlobalBalances,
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

  /**
   * Dispatch bulk transactions from CSV import
   * Updates the target month's ending balances and stores transactions
   */
  const dispatchTransactions = (
    assetId: string,
    importedTransactions: Transaction[],
    targetMonth?: number
  ) => {
    const month = targetMonth ?? viewMonth;

    updateYearsData(activeYear, (prev) => {
      // Calculate net balance change and process transactions
      let netChange = 0;
      const processedTransactions = importedTransactions.map((tx) => {
        if (tx.type === "INCOME") {
          netChange += tx.amount;
        } else if (tx.type === "EXPENSE") {
          netChange -= tx.amount;
        }

        return {
          ...tx,
          // Ensure compatibility with shared type
          category: tx.categoryId || "Uncategorized",
          importSource: tx.importSource || "CSV",
        };
      });

      // Get or create the month
      const currentMonth =
        prev.months[month] || createEmptyMonth(month, prev.globalBalances);

      const currentBalance =
        currentMonth.endingBalances?.assets?.[assetId] || 0;
      const newBalance = currentBalance + netChange;

      // Merge imported transactions with existing ones
      const existingTransactions = currentMonth.transactions || [];
      const mergedTransactions = [
        ...existingTransactions,
        ...processedTransactions,
      ];

      return {
        ...prev,
        months: {
          ...prev.months,
          [month]: {
            ...currentMonth,
            endingBalances: {
              ...currentMonth.endingBalances,
              assets: {
                ...currentMonth.endingBalances?.assets,
                [assetId]: newBalance,
              },
              funds: currentMonth.endingBalances?.funds || {},
            },
            transactions: mergedTransactions,
          },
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
        dispatchTransactions,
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
