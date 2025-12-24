import React from "react";
import { useTranslation } from "react-i18next";
import { Wallet, TrendingUp, Landmark } from "lucide-react";
import { useAssets } from "../../application/useAssets";
import { formatCurrency } from "../../../../shared/utils";
import Card from "../../../../components/ui/Card";

const AssetsWidget = () => {
  const { assets, getAssetBalance } = useAssets();
  const { t, i18n } = useTranslation();

  // Compute Stats
  let totalLiquidity = 0;
  let totalInvested = 0;

  assets.forEach((asset) => {
    const balance = getAssetBalance(asset.id);
    if (asset.type === "LIQUIDITY" || asset.type === "PHYSICAL") {
      totalLiquidity += balance;
    } else {
      totalInvested += balance;
    }
  });

  const totalNetWorth = totalLiquidity + totalInvested;

  return (
    <Card className="p-0 overflow-hidden border-none shadow-none bg-transparent">
      <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
        {/* Net Worth */}
        <div className="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 p-4 rounded-2xl flex items-center gap-4">
          <div className="p-3 rounded-full bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400">
            <Landmark size={24} />
          </div>
          <div>
            <p className="text-xs font-bold text-slate-500 uppercase">
              {t("sidebar.net_worth", "Patrimonio Netto")}
            </p>
            <p className="text-xl font-bold text-slate-800 dark:text-white">
              {formatCurrency(totalNetWorth, i18n.language)}
            </p>
          </div>
        </div>

        {/* Liquidity */}
        <div className="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 p-4 rounded-2xl flex items-center gap-4">
          <div className="p-3 rounded-full bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400">
            <Wallet size={24} />
          </div>
          <div>
            <p className="text-xs font-bold text-slate-500 uppercase">
              {t("dashboard.liquidity", "Liquidità")}
            </p>
            <p className="text-xl font-bold text-slate-800 dark:text-white">
              {formatCurrency(totalLiquidity, i18n.language)}
            </p>
          </div>
        </div>

        {/* Investments */}
        <div className="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 p-4 rounded-2xl flex items-center gap-4">
          <div className="p-3 rounded-full bg-amber-100 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400">
            <TrendingUp size={24} />
          </div>
          <div>
            <p className="text-xs font-bold text-slate-500 uppercase">
              {t("dashboard.investments", "Investimenti")}
            </p>
            <p className="text-xl font-bold text-slate-800 dark:text-white">
              {formatCurrency(totalInvested, i18n.language)}
            </p>
          </div>
        </div>
      </div>
    </Card>
  );
};

export default AssetsWidget;
