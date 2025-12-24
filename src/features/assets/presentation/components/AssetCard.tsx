import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import {
  Landmark,
  TrendingUp,
  Wallet,
  PiggyBank,
  Bitcoin,
  ClipboardList,
  Percent,
  Settings,
} from "lucide-react";
import Card from "../../../../core/ui/Card";
import { AssetAccount, AssetType, AssetTypeLabels } from "../../domain/types";
import { useAssets } from "../../application/useAssets";
import { formatCurrency } from "../../../../shared/utils";
import i18n from "../../../../core/i18n";
import { getAssetLogo } from "../../../../services/logoService";

// Load feature translations
import { it } from "../../locales/it";
import { en } from "../../locales/en";
if (!i18n.hasResourceBundle("it", "assets"))
  i18n.addResourceBundle("it", "translation", { assets: it }, true, true);
if (!i18n.hasResourceBundle("en", "assets"))
  i18n.addResourceBundle("en", "translation", { assets: en }, true, true);

interface AssetCardProps {
  asset: AssetAccount;
  onClick: (asset: AssetAccount) => void;
  onEdit: (e: React.MouseEvent, asset: AssetAccount) => void;
}

const AssetCard: React.FC<AssetCardProps> = ({ asset, onClick, onEdit }) => {
  const { t } = useTranslation();
  const { calculateSmartStats } = useAssets();
  const [logoError, setLogoError] = useState(false);

  const { balance, monthlyYield, projectedYear } = calculateSmartStats(asset);

  // Check for logo match
  const logoMatch = getAssetLogo(asset.name);

  // Fallback Icon & Type Styles
  let FallbackIcon = Landmark;
  let typeLabel = AssetTypeLabels[asset.type] || t("assets.liquidity");
  let typeColor = "text-blue-500 bg-blue-100 dark:bg-blue-900/30";

  switch (asset.type) {
    case AssetType.LIQUIDITY:
      FallbackIcon = Landmark;
      typeColor = "text-blue-500 bg-blue-100 dark:bg-blue-900/30";
      break;
    case AssetType.INVESTMENT:
      FallbackIcon = TrendingUp;
      typeColor = "text-emerald-500 bg-emerald-100 dark:bg-emerald-900/30";
      break;
    case AssetType.PHYSICAL:
      FallbackIcon = Wallet;
      typeColor = "text-amber-500 bg-amber-100 dark:bg-amber-900/30";
      break;
    case AssetType.PIGGY_BANK:
      FallbackIcon = PiggyBank;
      typeColor = "text-pink-500 bg-pink-100 dark:bg-pink-900/30";
      break;
    case AssetType.CRYPTO:
      FallbackIcon = Bitcoin;
      typeColor = "text-orange-500 bg-orange-100 dark:bg-orange-900/30";
      break;
    case AssetType.ALLOCATION:
      FallbackIcon = ClipboardList;
      typeColor = "text-purple-500 bg-purple-100 dark:bg-purple-900/30";
      break;
  }

  const interestRate = asset.interestConfig?.annualRate || 0;

  // Render logo or fallback icon
  const renderIcon = () => {
    if (logoMatch && !logoError) {
      return (
        <img
          src={logoMatch.url}
          alt={logoMatch.name}
          className="w-10 h-10 rounded-xl object-contain bg-white"
          onError={() => setLogoError(true)}
        />
      );
    }
    return (
      <div className={`p-4 rounded-2xl ${typeColor} shrink-0`}>
        <FallbackIcon size={20} />
      </div>
    );
  };

  return (
    <Card
      className="flex flex-col md:flex-row items-center gap-6 relative overflow-hidden cursor-pointer hover:border-emerald-500/50 hover:shadow-lg transition-all"
      onClick={() => onClick(asset)}
    >
      {renderIcon()}

      <div className="flex-1 text-center md:text-left">
        <h3 className="font-bold text-lg text-slate-800 dark:text-white">
          {asset.name}
        </h3>
        <span className="text-xs font-bold uppercase tracking-wider text-slate-400">
          {typeLabel}
        </span>
      </div>

      {/* Smart Flows Stats */}
      {interestRate > 0 && (
        <div className="flex gap-6 border-l border-slate-200 dark:border-slate-800 pl-6">
          <div className="text-center md:text-right">
            <p className="text-[10px] text-slate-500 uppercase font-bold flex items-center gap-1 justify-end">
              <Percent size={10} /> {t("assets.rate")}
            </p>
            <p className="text-emerald-500 font-mono font-bold">
              {interestRate}%
            </p>
          </div>
          <div className="text-center md:text-right">
            <p className="text-[10px] text-slate-500 uppercase font-bold">
              {t("assets.monthly_yield")}
            </p>
            <p className="text-emerald-500 font-mono font-bold">
              +{formatCurrency(monthlyYield, i18n.language)}
            </p>
          </div>
        </div>
      )}

      <div className="flex items-center gap-4 pl-4 border-l border-slate-200 dark:border-slate-800">
        <div className="text-center md:text-right min-w-[120px]">
          <p className="text-xs text-slate-500 uppercase font-bold mb-1">
            {t("assets.balance")}
          </p>
          <p className="text-2xl font-mono font-bold text-slate-900 dark:text-white tracking-tight">
            {formatCurrency(balance, i18n.language)}
          </p>
          {interestRate > 0 && (
            <p className="text-[10px] text-slate-400 mt-1">
              {t("assets.projected")}:{" "}
              {formatCurrency(projectedYear, i18n.language)}
            </p>
          )}
        </div>

        {/* Settings Button */}
        <button
          onClick={(e) => onEdit(e, asset)}
          className="p-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 bg-slate-100 dark:bg-slate-800 rounded-lg transition-colors"
        >
          <Settings size={20} />
        </button>
      </div>
    </Card>
  );
};

export default AssetCard;
