"use client";

import React, { useMemo } from "react";
import { useTranslation } from "react-i18next";
import { Wallet, TrendingUp, Landmark } from "lucide-react";
import { useAssets } from "../../application/useAssets";
import { useFinance } from "@context/FinanceContext";
import { usePrivacy } from "@context/PrivacyContext";
import { formatCurrency } from "../../../../shared/utils";
import { AssetAccount } from "../../domain/types";
import { AssetType } from "../../../../core/domain/base";

// Mini Sparkline Component with gradient fill
interface SparklineProps {
  color: string;
  data: number[];
  showLabels?: boolean;
}

const Sparkline: React.FC<SparklineProps> = ({
  color,
  data,
  showLabels = false,
}) => {
  if (data.length === 0) {
    return (
      <div className="w-full h-full flex items-center justify-center text-xs text-slate-400">
        Nessun dato
      </div>
    );
  }

  const max = Math.max(...data);
  const min = Math.min(...data);
  const range = max - min || 1;

  // Generate points for polyline
  const points = data
    .map((value, index) => {
      const x = data.length > 1 ? (index / (data.length - 1)) * 100 : 50;
      const y = 100 - ((value - min) / range) * 70 - 15;
      return `${x},${y}`;
    })
    .join(" ");

  // Generate unique gradient ID
  const gradientId = `sparkline-gradient-${color.replace("#", "")}`;

  return (
    <div className="w-full h-full relative">
      <svg
        viewBox="0 0 100 100"
        className="w-full h-full"
        preserveAspectRatio="none"
      >
        <defs>
          <linearGradient id={gradientId} x1="0%" y1="0%" x2="0%" y2="100%">
            <stop offset="0%" stopColor={color} stopOpacity="0.4" />
            <stop offset="100%" stopColor={color} stopOpacity="0.05" />
          </linearGradient>
        </defs>

        {/* Fill area */}
        <polygon
          points={`0,100 ${points} 100,100`}
          fill={`url(#${gradientId})`}
        />

        {/* Line */}
        <polyline
          points={points}
          fill="none"
          stroke={color}
          strokeWidth="2.5"
          strokeLinecap="round"
          strokeLinejoin="round"
        />

        {/* Last point indicator */}
        {data.length > 0 && (
          <circle
            cx={100}
            cy={100 - ((data[data.length - 1] - min) / range) * 70 - 15}
            r="3"
            fill={color}
          />
        )}
      </svg>

      {/* Month labels */}
      {showLabels && (
        <div className="absolute bottom-0 left-0 right-0 flex justify-between text-[8px] text-slate-500 px-1">
          <span>Gen</span>
          <span>Dic</span>
        </div>
      )}
    </div>
  );
};

const AssetsWidget = () => {
  const { assets, getAssetBalance } = useAssets();
  const { activeYear, currentYearData } = useFinance();
  const { isPrivacyMode } = usePrivacy();
  const { t, i18n } = useTranslation();

  // Build sparkline data from transactions for more dynamic visualization
  const sparklineData = useMemo(() => {
    if (!currentYearData?.months) {
      return { netWorth: [], liquidity: [], investments: [] };
    }

    // SSOT: Transactions are stored at year level, not month level
    const yearTransactions = currentYearData.transactions || [];

    // Collect all transactions sorted by date
    const allTransactions: {
      date: string;
      assetId: string;
      amount: number;
      type: string;
    }[] = [];

    yearTransactions.forEach((tx) => {
      // For asset transactions, track the toAssetId (deposit) or fromAssetId (withdraw)
      if (tx.toAssetId) {
        allTransactions.push({
          date: tx.date,
          assetId: tx.toAssetId,
          amount:
            tx.type === "INCOME" || tx.type === "TRANSFER" ? tx.amount : 0,
          type: tx.type,
        });
      }
      if (tx.fromAssetId) {
        allTransactions.push({
          date: tx.date,
          assetId: tx.fromAssetId,
          amount:
            tx.type === "EXPENSE" || tx.type === "TRANSFER" ? -tx.amount : 0,
          type: tx.type,
        });
      }
    });

    // If we have transactions, build running balance points
    if (allTransactions.length > 0) {
      // Sort transactions by date
      allTransactions.sort(
        (a, b) => new Date(a.date).getTime() - new Date(b.date).getTime()
      );

      // Get starting balances from month 0 or use global balances
      const initialBalances: Record<string, number> = {};
      assets.forEach((asset) => {
        initialBalances[asset.id] =
          currentYearData.globalBalances?.assets?.[asset.id] || 0;
      });

      // Build running totals
      const netWorthPoints: number[] = [];
      const liquidityPoints: number[] = [];
      const investmentsPoints: number[] = [];

      // Calculate initial point
      let runningLiquidity = 0;
      let runningInvestments = 0;
      assets.forEach((asset) => {
        const balance = initialBalances[asset.id] || 0;
        if (
          asset.type === AssetType.LIQUIDITY ||
          asset.type === AssetType.PHYSICAL
        ) {
          runningLiquidity += balance;
        } else {
          runningInvestments += balance;
        }
      });

      // Add starting point
      netWorthPoints.push(runningLiquidity + runningInvestments);
      liquidityPoints.push(runningLiquidity);
      investmentsPoints.push(runningInvestments);

      // Process each transaction to create variation points
      const runningBalances = { ...initialBalances };
      allTransactions.forEach((tx) => {
        if (tx.amount !== 0) {
          runningBalances[tx.assetId] =
            (runningBalances[tx.assetId] || 0) + tx.amount;

          // Recalculate totals
          let liq = 0;
          let inv = 0;
          assets.forEach((asset) => {
            const bal = runningBalances[asset.id] || 0;
            if (
              asset.type === AssetType.LIQUIDITY ||
              asset.type === AssetType.PHYSICAL
            ) {
              liq += bal;
            } else {
              inv += bal;
            }
          });

          netWorthPoints.push(liq + inv);
          liquidityPoints.push(liq);
          investmentsPoints.push(inv);
        }
      });

      return {
        netWorth: netWorthPoints,
        liquidity: liquidityPoints,
        investments: investmentsPoints,
      };
    }

    // Fallback: use monthly ending balances
    const netWorthData: number[] = [];
    const liquidityData: number[] = [];
    const investmentsData: number[] = [];

    for (let month = 0; month < 12; month++) {
      const monthData = currentYearData.months[month];
      if (!monthData?.endingBalances?.assets) continue;

      let monthLiquidity = 0;
      let monthInvestments = 0;

      assets.forEach((asset) => {
        const balance = monthData.endingBalances.assets[asset.id] || 0;
        if (
          asset.type === AssetType.LIQUIDITY ||
          asset.type === AssetType.PHYSICAL
        ) {
          monthLiquidity += balance;
        } else {
          monthInvestments += balance;
        }
      });

      netWorthData.push(monthLiquidity + monthInvestments);
      liquidityData.push(monthLiquidity);
      investmentsData.push(monthInvestments);
    }

    return {
      netWorth: netWorthData,
      liquidity: liquidityData,
      investments: investmentsData,
    };
  }, [currentYearData, assets]);

  // Compute current totals
  let totalLiquidity = 0;
  let totalInvested = 0;

  assets.forEach((asset) => {
    const balance = getAssetBalance(asset.id);
    if (
      asset.type === AssetType.LIQUIDITY ||
      asset.type === AssetType.PHYSICAL
    ) {
      totalLiquidity += balance;
    } else {
      totalInvested += balance;
    }
  });

  const totalNetWorth = totalLiquidity + totalInvested;

  return (
    <div className="h-full overflow-hidden">
      <div className="h-full grid grid-cols-1 md:grid-cols-3 gap-4">
        {/* Net Worth */}
        <div className="h-full overflow-hidden bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 p-4 rounded-2xl flex flex-col">
          {/* Upper half - Info */}
          <div className="flex items-center gap-4 shrink-0">
            <div className="p-3 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 shrink-0">
              <Landmark size={24} />
            </div>
            <div className="min-w-0 flex-1">
              <p className="text-xs font-bold text-slate-500 uppercase whitespace-nowrap">
                {t("sidebar.net_worth", "Patrimonio Netto")}
              </p>
              <p className="text-xl font-bold text-slate-800 dark:text-white truncate">
                {formatCurrency(
                  totalNetWorth,
                  i18n.language,
                  "EUR",
                  isPrivacyMode
                )}
              </p>
            </div>
          </div>
          {/* Lower half - Chart */}
          <div className="flex-1 mt-3 min-h-0">
            <Sparkline
              color="#10b981"
              data={
                sparklineData.netWorth.length > 0
                  ? sparklineData.netWorth
                  : [totalNetWorth]
              }
            />
          </div>
        </div>

        {/* Liquidity */}
        <div className="h-full overflow-hidden bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 p-4 rounded-2xl flex flex-col">
          {/* Upper half - Info */}
          <div className="flex items-center gap-4 shrink-0">
            <div className="p-3 rounded-full bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 shrink-0">
              <Wallet size={24} />
            </div>
            <div className="min-w-0 flex-1">
              <p className="text-xs font-bold text-slate-500 uppercase whitespace-nowrap">
                {t("dashboard.liquidity", "Liquidità Totale")}
              </p>
              <p className="text-xl font-bold text-slate-800 dark:text-white truncate">
                {formatCurrency(
                  totalLiquidity,
                  i18n.language,
                  "EUR",
                  isPrivacyMode
                )}
              </p>
            </div>
          </div>
          {/* Lower half - Chart */}
          <div className="flex-1 mt-3 min-h-0">
            <Sparkline
              color="#3b82f6"
              data={
                sparklineData.liquidity.length > 0
                  ? sparklineData.liquidity
                  : [totalLiquidity]
              }
            />
          </div>
        </div>

        {/* Investments */}
        <div className="h-full overflow-hidden bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 p-4 rounded-2xl flex flex-col">
          {/* Upper half - Info */}
          <div className="flex items-center gap-4 shrink-0">
            <div className="p-3 rounded-full bg-amber-100 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400 shrink-0">
              <TrendingUp size={24} />
            </div>
            <div className="min-w-0 flex-1">
              <p className="text-xs font-bold text-slate-500 uppercase whitespace-nowrap">
                {t("dashboard.investments", "Investimenti")}
              </p>
              <p className="text-xl font-bold text-slate-800 dark:text-white truncate">
                {formatCurrency(
                  totalInvested,
                  i18n.language,
                  "EUR",
                  isPrivacyMode
                )}
              </p>
            </div>
          </div>
          {/* Lower half - Chart */}
          <div className="flex-1 mt-3 min-h-0">
            <Sparkline
              color="#f59e0b"
              data={
                sparklineData.investments.length > 0
                  ? sparklineData.investments
                  : [totalInvested]
              }
            />
          </div>
        </div>
      </div>
    </div>
  );
};

export default AssetsWidget;
