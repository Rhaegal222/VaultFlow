import { FinancialState, AppConfiguration, AssetType, YearlyData, Notification, StrategyTask, Frequency } from '../types';
import i18n from '../core/i18n';

export const isUrgentDeadline = (isoDateString: string): boolean => {
  const now = new Date();
  const deadline = new Date(isoDateString);
  const diffMs = deadline.getTime() - now.getTime();
  const diffHours = diffMs / (1000 * 60 * 60);
  return diffHours > 0 && diffHours <= 48;
};

// V2.2: Universal Recurrence Normalization
export const normalizeToMonthly = (amount: number, frequency: Frequency): number => {
  if (!amount) return 0;
  switch (frequency) {
    case 'MONTHLY': return amount;
    case 'QUARTERLY': return amount / 3;
    case 'BIANNUAL': return amount / 6;
    case 'ANNUAL': return amount / 12;
    case 'BIENNIAL': return amount / 24;
    default: return amount;
  }
};

// V2.2: Sum of all configured sinking funds (using normalized monthlyAllocation)
export const calculateTotalSinkingFunds = (config: AppConfiguration): number => {
  if (!config.sinkingFunds) return 0;
  return config.sinkingFunds.reduce((total, fund) => {
    const itemsSum = fund.items ? fund.items.reduce((s, i) => s + (i.monthlyAllocation || 0), 0) : 0;
    return total + itemsSum;
  }, 0);
};

// V2.2: Dynamic Subscription Calculation (Universal Normalization)
export const calculateTotalSubscriptions = (config: AppConfiguration): number => {
  if (!config.profile.lifestyle.subscriptions) return 0;
  return config.profile.lifestyle.subscriptions.reduce((sum, sub) => {
    return sum + normalizeToMonthly(sub.cost, sub.frequency);
  }, 0);
};

export const checkStatementReadiness = (state: FinancialState, config: AppConfiguration): { ready: boolean; reason?: string } => {
  if (!config.assets || config.assets.length === 0) {
    return { ready: false, reason: "Nessun asset configurato. Vai in Configurazione." };
  }
  return { ready: true };
};

// V2.8: Month-Aware Progress Calculation
export const calculateMonthlyProgress = (state: FinancialState, config: AppConfiguration, monthIndex: number): number => {
  const tasks = getMonthlyStrategyTasks(state, config, monthIndex);
  const completed = tasks.filter(t => t.isCompleted).length;
  if (tasks.length === 0) return 0;
  return Math.round((completed / tasks.length) * 100);
};

// V2.8: Annual Progress based on fully completed months
export const calculateAnnualProgress = (state: FinancialState, config: AppConfiguration): number => {
  let completedMonths = 0;
  for (let m = 0; m < 12; m++) {
      const tasks = getMonthlyStrategyTasks(state, config, m);
      if (tasks.length > 0 && tasks.every(t => t.isCompleted)) {
          completedMonths++;
      }
  }
  return Math.round((completedMonths / 12) * 100);
};

// V2.8: Month-Aware Strategy Generator
export const getMonthlyStrategyTasks = (state: FinancialState, config: AppConfiguration, monthIndex: number = new Date().getMonth()): StrategyTask[] => {
    const tasks: StrategyTask[] = [];
    const completedMap = state.monthlyTasks || {};
    
    // Prefix keys with month index (e.g., "0_STEP_1")
    const getKey = (stepId: string) => `${monthIndex}_${stepId}`;

    // --- PROTOCOLLO BANCOMAT INVERSO ---

    // 1. Income Verification (Dynamic)
    const standardIncome = config.incomeSources.filter(i => i.isStandard).reduce((s, i) => s + i.expectedAmount, 0);
    const hasIncomeConfig = config.incomeSources.length > 0;
    
    tasks.push({
        id: getKey('STEP_1'),
        step: 1,
        label: hasIncomeConfig ? i18n.t('strategy.step_1') : i18n.t('strategy.step_1_setup'),
        targetAmount: standardIncome,
        actionType: 'CHECK',
        isCompleted: !!completedMap[getKey('STEP_1')]
    });

    // 2. Sinking Funds Allocation (Total from sub-items)
    const totalFunds = calculateTotalSinkingFunds(config);
    const hasFunds = config.sinkingFunds.length > 0;

    tasks.push({
        id: getKey('STEP_2'),
        step: 2,
        label: hasFunds ? i18n.t('strategy.step_2') : i18n.t('strategy.step_2_setup'),
        targetAmount: totalFunds,
        actionType: 'TRANSFER',
        isCompleted: !!completedMap[getKey('STEP_2')]
    });

    // 3. Fixed Costs & Lifestyle Budget Segregation
    const totalSubs = calculateTotalSubscriptions(config);
    const lifeBudget = config.profile.lifestyle.dailyBudget * 30; // Monthly projection
    const totalFixed = totalSubs + lifeBudget;
    
    tasks.push({
        id: getKey('STEP_3'),
        step: 3,
        label: i18n.t('strategy.step_3'),
        targetAmount: totalFixed,
        actionType: 'CHECK',
        isCompleted: !!completedMap[getKey('STEP_3')]
    });

    // 4. Physical Cash Reintegration
    const physicalAsset = config.assets.find(a => a.type === AssetType.PHYSICAL);
    if (physicalAsset) {
        tasks.push({
            id: getKey('STEP_4'),
            step: 4,
            label: i18n.t('strategy.step_4'),
            targetAmount: 0, // Variable
            actionType: 'CHECK',
            isCompleted: !!completedMap[getKey('STEP_4')]
        });
    }

    // 5. Surplus Execution
    const surplus = standardIncome - totalFunds - totalFixed;
    
    tasks.push({
        id: getKey('STEP_5'),
        step: 5,
        label: i18n.t('strategy.step_5'),
        targetAmount: Math.max(0, surplus),
        actionType: 'TRANSFER',
        isCompleted: !!completedMap[getKey('STEP_5')]
    });

    return tasks;
};

export const formatCurrency = (val: number, locale: string = 'it-IT') => {
  const currency = 'EUR';
  try {
      return new Intl.NumberFormat(locale === 'en' ? 'en-US' : 'it-IT', { style: 'currency', currency }).format(val);
  } catch (e) {
      return new Intl.NumberFormat('it-IT', { style: 'currency', currency }).format(val);
  }
};

export const formatDate = (dateStr: string) => {
    return new Date(dateStr).toLocaleDateString('it-IT', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
};

export const getSystemInsights = (currentData: YearlyData, isDirty: boolean): Notification[] => {
  const insights: Notification[] = [];
  const now = Date.now();
  const currentMonth = new Date().getMonth();

  if (isDirty) {
    insights.push({
      id: 'sys-dirty',
      type: 'ALERT',
      title: i18n.t('notifications.alerts.security_title'),
      message: i18n.t('notifications.alerts.security_msg'),
      isRead: false,
      timestamp: now
    });
  }

  // Check only current month tasks for insights
  const tasks = getMonthlyStrategyTasks(currentData.financials, currentData.configuration, currentMonth);
  const pendingTasks = tasks.filter(t => !t.isCompleted);
  if (pendingTasks.length > 0) {
      insights.push({
          id: 'sys-tasks-pending',
          type: 'TASK',
          title: 'Strategia Incompleta', 
          message: `${pendingTasks.length} step da completare questo mese.`,
          isRead: false,
          timestamp: now
      });
  }

  return insights;
};

export const calculateAuctionBreakdown = (hammerPrice: number) => {
    // Standard IVG rates (approximate for generic use)
    const buyersPremiumRate = 0.10; // 10%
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
        balanceToPay: totalCost
    };
};