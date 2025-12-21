import { AUCTION_CONSTANTS, CAR_FUND } from '../constants';
import { MonthlyProjection, FinancialState, AuctionCostBreakdown, AppConfiguration, AssetType } from '../types';

export const calculateAuctionBreakdown = (hammerPrice: number): AuctionCostBreakdown => {
  const buyersPremium = hammerPrice * AUCTION_CONSTANTS.BUYERS_PREMIUM;
  const fixedFee = AUCTION_CONSTANTS.FIXED_FEE;
  const totalCost = hammerPrice + buyersPremium + fixedFee;
  const depositRequired = AUCTION_CONSTANTS.DEPOSIT_DEFAULT; 
  
  return {
    hammerPrice,
    buyersPremium,
    fixedFee,
    totalCost,
    depositRequired,
    balanceToPay: totalCost - depositRequired
  };
};

export const isUrgentDeadline = (isoDateString: string): boolean => {
  const now = new Date();
  const deadline = new Date(isoDateString);
  const diffMs = deadline.getTime() - now.getTime();
  const diffHours = diffMs / (1000 * 60 * 60);
  return diffHours > 0 && diffHours <= 48;
};

export const calculateMonthlyVehicleAccrual = (config: AppConfiguration): number => {
  const { costs } = config.profile.vehicle;
  const annualFixed = costs.bollo + costs.insurance + costs.revision;
  return (annualFixed / 12) + costs.monthlyUnforeseen;
};

export const checkStatementReadiness = (state: FinancialState, config: AppConfiguration): { ready: boolean; reason?: string } => {
  // VAL_01: Assets defined
  if (!config.assets || config.assets.length === 0) {
    return { ready: false, reason: "Nessun asset configurato." };
  }
  
  // VAL_02: Positive Net Worth
  let totalAssets = 0;
  Object.values(state.assetBalances).forEach(v => totalAssets += v);
  
  if (totalAssets <= 0) {
    return { ready: false, reason: "Saldi asset assenti o negativi." };
  }

  // VAL_03: Car Fund warning
  if (state.carFundBalance < 0) {
     return { ready: false, reason: "Fondo Garage in negativo." };
  }

  return { ready: true };
};

export const calculateMonthlyProgress = (state: FinancialState, config: AppConfiguration): number => {
  let stepsCompleted = 0;
  const totalSteps = 4;

  // Step 1: Income Received (Check main liquidity account > 0)
  const liquidityAssets = config.assets.filter(a => a.type === AssetType.LIQUIDITY).map(a => a.id);
  const totalLiquid = liquidityAssets.reduce((sum, id) => sum + (state.assetBalances[id] || 0), 0);
  
  if (totalLiquid > 0) stepsCompleted++;
  
  // Step 2: Car Fund Accrued
  if (state.carFundBalance >= CAR_FUND.MONTHLY_TOTAL) stepsCompleted++;

  // Step 3: Physical Cash (If enabled)
  const physicalAsset = config.assets.find(a => a.type === AssetType.PHYSICAL && a.trackingEnabled);
  if (physicalAsset) {
      if ((state.assetBalances[physicalAsset.id] || 0) > 0) stepsCompleted++;
  } else {
      stepsCompleted++; // Skipped count as done
  }

  // Step 4: Surplus/Investments
  const investAssets = config.assets.filter(a => a.type === AssetType.INVESTMENT).map(a => a.id);
  const totalInvest = investAssets.reduce((sum, id) => sum + (state.assetBalances[id] || 0), 0);
  
  if (totalInvest > 0) stepsCompleted++;

  return Math.round((stepsCompleted / totalSteps) * 100);
};

export const generateProjections = (state: FinancialState, config: AppConfiguration, months: number = 12): MonthlyProjection[] => {
  const projections: MonthlyProjection[] = [];
  const today = new Date();

  // Initial values
  let currentBalances = { ...state.assetBalances };

  for (let i = 0; i < months; i++) {
    const d = new Date(today.getFullYear(), today.getMonth() + i, 1);
    
    let monthLiquid = 0;
    let monthInvested = 0;

    // Apply interest to each asset
    config.assets.forEach(asset => {
        let val = currentBalances[asset.id] || 0;
        
        if (asset.interestConfig.enabled && asset.interestConfig.annualRate > 0) {
            const monthlyRate = asset.interestConfig.annualRate / 12;
            val = val * (1 + monthlyRate);
        }
        
        currentBalances[asset.id] = val;

        if (asset.type === AssetType.LIQUIDITY || asset.type === AssetType.PHYSICAL) {
            monthLiquid += val;
        } else {
            monthInvested += val;
        }
    });

    projections.push({
      month: d.toLocaleDateString('it-IT', { month: 'short', year: '2-digit' }),
      liquid: parseFloat(monthLiquid.toFixed(2)),
      invested: parseFloat(monthInvested.toFixed(2)),
      total: parseFloat((monthLiquid + monthInvested).toFixed(2)),
    });
  }

  return projections;
};

export const generateSimulatedTrend = (currentValue: number, volatility: number = 0.02, points: number = 15) => {
  const data = [];
  let val = currentValue * (1 - (volatility * points * 0.5));
  for (let i = 0; i < points; i++) {
    const change = val * (Math.random() * volatility - (volatility/3));
    val = i === points - 1 ? currentValue : val + change;
    data.push({ value: val });
  }
  return data;
};

export const formatCurrency = (val: number) => {
  return new Intl.NumberFormat('it-IT', { style: 'currency', currency: 'EUR' }).format(val);
};

export const formatPercentage = (val: number) => {
  return new Intl.NumberFormat('it-IT', { style: 'percent', minimumFractionDigits: 2 }).format(val);
};

export const formatDate = (dateStr: string) => {
    return new Date(dateStr).toLocaleDateString('it-IT', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
};