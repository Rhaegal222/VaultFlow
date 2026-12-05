"use client";

import React from "react";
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
  ArrowUpRight,
  ArrowDownRight,
  Clock,
} from "lucide-react";
import Card from "../../../../core/ui/Card";
import { AssetType, Frequency } from "../../../../core/domain/base";
import { AssetAccount, AssetTypeLabels } from "../../domain/types";
import { useAssets } from "../../application/useAssets";
import { calculateCryptoValuation } from "../../domain/logic";
import { formatCurrency } from "../../../../shared/utils";
import i18n from "../../../../core/i18n";
import { usePrivacy } from "../../../../context/PrivacyContext";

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
  // Live EUR unit price for asset.cryptoConfig.coinId, when asset is CRYPTO.
  cryptoLivePrice?: number;
  // Minutes since the crypto price snapshot was fetched (staleness indicator).
  cryptoPriceMinutesAgo?: number | null;
}

const AssetCard: React.FC<AssetCardProps> = ({
  asset,
  onClick,
  onEdit,
  cryptoLivePrice,
  cryptoPriceMinutesAgo,
}) => {
  const { t } = useTranslation();
  const { calculateSmartStats } = useAssets();
  const { isPrivacyMode } = usePrivacy();

  const { balance, monthlyYield, projectedYear } = calculateSmartStats(asset);

  const cryptoConfig = asset.cryptoConfig;
  const cryptoValuation = cryptoConfig
    ? calculateCryptoValuation(
        cryptoConfig.quantity,
        cryptoConfig.costBasis,
        cryptoLivePrice ?? null
      )
    : null;

  // Icon & Type Styles based on asset type
  let TypeIcon = Landmark;
  const typeLabel = AssetTypeLabels[asset.type] || t("assets.liquidity");
  let typeColor = "text-blue-500 bg-blue-100 dark:bg-blue-900/30";

  switch (asset.type) {
    case AssetType.LIQUIDITY:
      TypeIcon = Landmark;
      typeColor = "text-blue-500 bg-blue-100 dark:bg-blue-900/30";
      break;
    case AssetType.INVESTMENT:
      TypeIcon = TrendingUp;
      typeColor = "text-emerald-500 bg-emerald-100 dark:bg-emerald-900/30";
      break;
    case AssetType.PHYSICAL:
      TypeIcon = Wallet;
      typeColor = "text-amber-500 bg-amber-100 dark:bg-amber-900/30";
      break;
    case AssetType.PIGGY_BANK:
      TypeIcon = PiggyBank;
      typeColor = "text-pink-500 bg-pink-100 dark:bg-pink-900/30";
      break;
    case AssetType.CRYPTO:
      TypeIcon = Bitcoin;
      typeColor = "text-orange-500 bg-orange-100 dark:bg-orange-900/30";
      break;
    case AssetType.ALLOCATION:
      TypeIcon = ClipboardList;
      typeColor = "text-purple-500 bg-purple-100 dark:bg-purple-900/30";
      break;
  }

  const interestRate = asset.interestConfig?.annualRate || 0;

  // Render icon based on asset type
  const renderIcon = () => (
    <div className={`p-4 rounded-2xl ${typeColor} shrink-0`}>
      <TypeIcon size={20} />
    </div>
  );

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
              +
              {formatCurrency(
                monthlyYield,
                i18n.language,
                "EUR",
                isPrivacyMode
              )}
            </p>
          </div>
        </div>
      )}

      {/* Crypto: live value + unrealized gain/loss + staleness indicator */}
      {cryptoConfig && cryptoValuation && (
        <div className="flex flex-col items-center md:items-end gap-1 border-l border-slate-200 dark:border-slate-800 pl-6">
          {cryptoValuation.gainLoss !== null ? (
            <div
              className={`flex items-center gap-1 font-mono font-bold text-sm ${
                cryptoValuation.gainLoss >= 0
                  ? "text-emerald-500"
                  : "text-rose-500"
              }`}
            >
              {cryptoValuation.gainLoss >= 0 ? (
                <ArrowUpRight size={14} />
              ) : (
                <ArrowDownRight size={14} />
              )}
              {formatCurrency(
                Math.abs(cryptoValuation.gainLoss),
                i18n.language,
                "EUR",
                isPrivacyMode
              )}
              {cryptoValuation.gainLossPct !== null && (
                <span>
                  ({cryptoValuation.gainLossPct >= 0 ? "+" : ""}
                  {cryptoValuation.gainLossPct.toFixed(2)}%)
                </span>
              )}
            </div>
          ) : (
            <span className="text-xs text-slate-400">
              {t("assets.crypto_price_unavailable", "Prezzo non disponibile")}
            </span>
          )}
          {cryptoPriceMinutesAgo !== null &&
            cryptoPriceMinutesAgo !== undefined && (
              <span className="flex items-center gap-1 text-[10px] text-slate-400">
                <Clock size={10} />
                {t("assets.crypto_prices_updated", {
                  defaultValue: "aggiornato {{minutes}}m fa",
                  minutes: cryptoPriceMinutesAgo,
                })}
              </span>
            )}
        </div>
      )}

      <div className="flex items-center gap-4 pl-4 border-l border-slate-200 dark:border-slate-800">
        <div className="text-center md:text-right min-w-[120px]">
          <p className="text-xs text-slate-500 uppercase font-bold mb-1">
            {t("assets.balance")}
          </p>
          <p className="text-2xl font-mono font-bold text-slate-900 dark:text-white tracking-tight">
            {formatCurrency(balance, i18n.language, "EUR", isPrivacyMode)}
          </p>
          {interestRate > 0 && (
            <p className="text-[10px] text-slate-400 mt-1">
              {t("assets.projected")}:{" "}
              {formatCurrency(
                projectedYear,
                i18n.language,
                "EUR",
                isPrivacyMode
              )}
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
