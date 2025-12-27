import {
  FinancialState,
  AppConfiguration,
  AssetType,
  YearlyData,
  MonthlyData,
  StrategyStepProgress,
  Notification,
  StrategyTask,
  Frequency,
} from "../types";
import i18n from "../core/i18n";

/**
 * Creates an empty MonthlyData structure with initial balances
 */
export function createEmptyMonth(
  monthIndex: number,
  initialBalances: {
    assets: Record<string, number>;
    funds: Record<string, number>;
  }
): MonthlyData {
  return {
    monthIndex,
    status: "OPEN",
    endingBalances: {
      assets: { ...initialBalances.assets },
      funds: { ...initialBalances.funds },
    },
    strategyProgress: [],
    transactions: [],
  };
}

/**
 * Calculates initial balances for a target month using carry-over logic.
 * - Month M starts with ending balances from Month M-1
 * - January starts with December of previous year (or zeros if no previous year)
 */
export function calculateInitialBalances(
  targetMonth: number,
  yearData: YearlyData,
  previousYearData?: YearlyData
): { assets: Record<string, number>; funds: Record<string, number> } {
  // Default empty balances
  const emptyBalances = {
    assets: {} as Record<string, number>,
    funds: {} as Record<string, number>,
  };

  if (targetMonth === 0) {
    // January: get from December of previous year
    if (previousYearData?.months?.[11]) {
      return {
        assets: { ...previousYearData.months[11].endingBalances.assets },
        funds: { ...previousYearData.months[11].endingBalances.funds },
      };
    }
    // No previous year - use configuration defaults or zeros
    return emptyBalances;
  }

  // Other months: get from previous month
  const prevMonth = yearData.months?.[targetMonth - 1];
  if (prevMonth) {
    return {
      assets: { ...prevMonth.endingBalances.assets },
      funds: { ...prevMonth.endingBalances.funds },
    };
  }

  return emptyBalances;
}

/**
 * Applies monthly interest to assets configured with interest rates.
 * Returns a map of assetId -> interest amount applied.
 */
export function applyMonthlyInterest(
  monthData: MonthlyData,
  config: AppConfiguration
): Record<string, number> {
  const interestApplied: Record<string, number> = {};

  config.assets.forEach((asset) => {
    if (asset.interestConfig.enabled && asset.interestConfig.annualRate > 0) {
      const balance = monthData.endingBalances.assets[asset.id] || 0;
      const monthlyRate = asset.interestConfig.annualRate / 100 / 12;
      const interest = balance * monthlyRate;

      if (interest > 0) {
        interestApplied[asset.id] = interest;
        monthData.endingBalances.assets[asset.id] = balance + interest;
      }
    }
  });

  return interestApplied;
}

/**
 * Initializes all 12 months for a year with carry-over logic
 */
export function initializeYearMonths(
  config: AppConfiguration,
  initialBalances: {
    assets: Record<string, number>;
    funds: Record<string, number>;
  }
): Record<number, MonthlyData> {
  const months: Record<number, MonthlyData> = {};
  let currentBalances = { ...initialBalances };

  for (let m = 0; m < 12; m++) {
    months[m] = createEmptyMonth(m, currentBalances);
    // Each subsequent month starts with previous month's ending balances
    currentBalances = {
      assets: { ...months[m].endingBalances.assets },
      funds: { ...months[m].endingBalances.funds },
    };
  }

  return months;
}

export const isUrgentDeadline = (isoDateString: string): boolean => {
  const now = new Date();
  const deadline = new Date(isoDateString);
  const diffMs = deadline.getTime() - now.getTime();
  const diffHours = diffMs / (1000 * 60 * 60);
  return diffHours > 0 && diffHours <= 48;
};

// V2.2: Universal Recurrence Normalization
export const normalizeToMonthly = (
  amount: number,
  frequency: Frequency
): number => {
  if (!amount) return 0;
  switch (frequency) {
    case "WEEKLY":
      return (amount * 52) / 12;
    case "BIWEEKLY":
      return (amount * 26) / 12;
    case "MONTHLY":
      return amount;
    case "QUARTERLY":
      return amount / 3;
    case "BIANNUAL":
      return amount / 6;
    case "ANNUAL":
      return amount / 12;
    case "BIENNIAL":
      return amount / 24;
    default:
      return amount;
  }
};

// V2.2: Sum of all configured sinking funds (using normalized monthlyAllocation)
export const calculateTotalSinkingFunds = (
  config: AppConfiguration
): number => {
  if (!config.sinkingFunds) return 0;
  return config.sinkingFunds.reduce((total, fund) => {
    const itemsSum = fund.items
      ? fund.items.reduce((s, i) => s + (i.monthlyAllocation || 0), 0)
      : 0;
    return total + itemsSum;
  }, 0);
};

// V2.2: Dynamic Subscription Calculation (Universal Normalization)
export const calculateTotalSubscriptions = (
  config: AppConfiguration
): number => {
  if (!config.profile.lifestyle.subscriptions) return 0;
  return config.profile.lifestyle.subscriptions.reduce((sum, sub) => {
    return sum + normalizeToMonthly(sub.cost, sub.frequency);
  }, 0);
};

// V3.1: Garage Impact Calculation
export const calculateTotalVehicles = (config: AppConfiguration): number => {
  if (!config.profile.vehicles) return 0;
  return config.profile.vehicles.reduce((sum, v) => {
    const taxMonthly = normalizeToMonthly(v.costs.tax || 0, "ANNUAL");
    const insuranceMonthly = normalizeToMonthly(
      v.costs.insurance || 0,
      v.costs.insuranceFreq || "ANNUAL"
    );
    const inspectionMonthly = normalizeToMonthly(
      v.costs.inspection || 0,
      "BIENNIAL"
    );
    const maintenanceMonthly = normalizeToMonthly(
      v.costs.maintenance || 0,
      v.costs.maintenanceFreq || "ANNUAL"
    );

    return (
      sum +
      taxMonthly +
      insuranceMonthly +
      inspectionMonthly +
      maintenanceMonthly
    );
  }, 0);
};

export const checkStatementReadiness = (
  state: FinancialState,
  config: AppConfiguration
): { ready: boolean; reason?: string } => {
  if (!config.assets || config.assets.length === 0) {
    return {
      ready: false,
      reason: "Nessun asset configurato. Vai in Configurazione.",
    };
  }
  return { ready: true };
};

// V2.8: Month-Aware Progress Calculation
export const calculateMonthlyProgress = (
  state: FinancialState,
  config: AppConfiguration,
  monthIndex: number
): number => {
  const tasks = getMonthlyStrategyTasks(state, config, monthIndex);
  const completed = tasks.filter((t) => t.isCompleted).length;
  if (tasks.length === 0) return 0;
  return Math.round((completed / tasks.length) * 100);
};

// V2.8: Annual Progress based on fully completed months
// V3.4: Fixed to use YearlyData for correct cross-month calculation
export const calculateAnnualProgress = (
  yearData: YearlyData,
  config: AppConfiguration
): number => {
  if (!yearData?.months) return 0;

  const activeStrategyId = config.activeStrategyId || "inverse_atm";
  const strategies = config.strategies || [];
  const activeStrategy = strategies.find((s) => s.id === activeStrategyId);
  if (!activeStrategy || activeStrategy.steps.length === 0) return 0;

  let completedMonths = 0;
  for (let m = 0; m < 12; m++) {
    const monthData = yearData.months[m];
    if (!monthData) continue;

    const progress = monthData.strategyProgress || [];
    const completedSteps = progress.filter((sp) => sp.isCompleted).length;

    // A month is "complete" if all strategy steps are done
    if (completedSteps >= activeStrategy.steps.length) {
      completedMonths++;
    }
  }
  return Math.round((completedMonths / 12) * 100);
};

// V2.8: Month-Aware Strategy Generator
// V2.8: Month-Aware Strategy Generator
export const getMonthlyStrategyTasks = (
  state: FinancialState,
  config: AppConfiguration,
  monthIndex: number = new Date().getMonth()
): StrategyTask[] => {
  const tasks: StrategyTask[] = [];
  const completedMap = state.monthlyTasks || {};

  // Prefix keys with month index (e.g., "0_STEP_1")
  const getKey = (stepId: string) => `${monthIndex}_${stepId}`;

  // Get Active Strategy
  const activeStrategyId = config.activeStrategyId || "inverse_atm";
  const strategies = config.strategies || [];
  const activeStrategy = strategies.find((s) => s.id === activeStrategyId);

  // Default Fallback if no strategy found (shouldn't happen with migration, but safe to handle)
  if (!activeStrategy) return tasks;

  // Helper for Amount Calculation
  const calculateStepAmount = (
    source: string,
    customAmount?: number
  ): number => {
    // 1. Income
    const standardIncome = config.incomeSources
      .filter((i) => i.isStandard)
      .reduce((s, i) => s + i.expectedAmount, 0);

    // 2. Funds
    const totalFunds = calculateTotalSinkingFunds(config);

    // 3. Lifestyle (New Logic V3.0)
    const variableCosts = (
      config.profile.lifestyle.budgetCategories || []
    ).reduce(
      (acc, cat) => acc + normalizeToMonthly(cat.amount, cat.frequency),
      0
    );

    const totalSubs = calculateTotalSubscriptions(config);
    const totalVehicles = calculateTotalVehicles(config);
    const totalLifestyle = variableCosts + totalSubs + totalVehicles;

    switch (source) {
      case "TOTAL_INCOME":
        return standardIncome;
      case "SINKING_FUNDS":
        return totalFunds;
      case "LIFESTYLE":
        return totalLifestyle;
      case "SURPLUS":
        return Math.max(0, standardIncome - totalFunds - totalLifestyle);
      case "CUSTOM":
        return customAmount || 0;
      default:
        return 0;
    }
  };

  // Generate Tasks from Strategy Steps
  activeStrategy.steps.forEach((step) => {
    const targetAmount = calculateStepAmount(
      step.flow.amountSource,
      step.flow.customAmount
    );

    tasks.push({
      id: getKey(step.id),
      step: step.order,
      label: step.label, // In future, use i18n key lookup if needed, for now standard strings
      targetAmount: targetAmount,
      actionType: step.type === "TRANSFER" ? "TRANSFER" : "CHECK",
      isCompleted: !!completedMap[getKey(step.id)],
    });
  });

  // Sort by order
  return tasks.sort((a, b) => a.step - b.step);
};

/**
 * Format currency (always uses Italian format: 1.234,56 €)
 * The locale parameter is kept for API compatibility but format is consistent
 */
export const formatCurrency = (
  val: number,
  _locale: string = "it-IT",
  currencyCode: string = "EUR",
  isHidden: boolean = false
) => {
  if (isHidden) return "**** €";
  // Always use Italian format for consistency: 1.234,56 €
  return new Intl.NumberFormat("it-IT", {
    style: "currency",
    currency: currencyCode,
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(val);
};

export const formatDate = (dateStr: string) => {
  return new Date(dateStr).toLocaleDateString("it-IT", {
    day: "numeric",
    month: "short",
    hour: "2-digit",
    minute: "2-digit",
  });
};

export const getSystemInsights = (
  currentData: YearlyData,
  isDirty: boolean
): Notification[] => {
  const insights: Notification[] = [];
  const now = Date.now();
  const currentMonth = new Date().getMonth();

  if (isDirty) {
    insights.push({
      id: "sys-dirty",
      type: "ALERT",
      title: i18n.t("notifications.alerts.security_title"),
      message: i18n.t("notifications.alerts.security_msg"),
      isRead: false,
      timestamp: now,
    });
  }

  // Check only current month tasks for insights
  const tasks = getMonthlyStrategyTasks(
    currentData.financials,
    currentData.configuration,
    currentMonth
  );
  const pendingTasks = tasks.filter((t) => !t.isCompleted);
  if (pendingTasks.length > 0) {
    insights.push({
      id: "sys-tasks-pending",
      type: "TASK",
      title: "Strategia Incompleta",
      message: `${pendingTasks.length} step da completare questo mese.`,
      isRead: false,
      timestamp: now,
    });
  }

  return insights;
};

export const calculateAuctionBreakdown = (hammerPrice: number) => {
  // Standard IVG rates (approximate for generic use)
  const buyersPremiumRate = 0.1; // 10%
  const vatRate = 0.22; // 22%

  const buyersPremium = hammerPrice * buyersPremiumRate;
  const vatOnPremium = buyersPremium * vatRate;
  const fixedFee = 0; // sometimes exists

  const totalCost = hammerPrice + buyersPremium + vatOnPremium + fixedFee;

  return {
    hammerPrice,
    buyersPremium: buyersPremium + vatOnPremium, // Gross premium
    fixedFee,
    totalCost,
    balanceToPay: totalCost,
  };
};
