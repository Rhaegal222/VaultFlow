"use client";

import React from "react";
import { useTranslation } from "react-i18next";
import { Car, ShieldCheck, RefreshCw, Wrench, Check } from "lucide-react";
import { ConfigurationCard } from "../../../../core/ui/ConfigurationCard";
import { Vehicle } from "../../domain/types";
import {
  calculateVehicleAnnualCost,
  calculateVehicleMonthlyCost,
} from "../../domain/logic";
import { formatCurrency } from "../../../../shared/utils";
import i18n from "../../../../core/i18n";
import { useGarage } from "../../application/useGarage";

// Load feature translations
import { it } from "../../locales/it";
import { en } from "../../locales/en";
if (!i18n.hasResourceBundle("it", "garage"))
  i18n.addResourceBundle("it", "translation", { garage: it }, true, true);
if (!i18n.hasResourceBundle("en", "garage"))
  i18n.addResourceBundle("en", "translation", { garage: en }, true, true);

// Icon for tax (from Garage.tsx)
const ReceiptEuro = ({
  size,
  className,
}: {
  size: number;
  className: string;
}) => (
  <svg
    xmlns="http://www.w3.org/2000/svg"
    width={size}
    height={size}
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    strokeWidth="2"
    strokeLinecap="round"
    strokeLinejoin="round"
    className={className}
  >
    <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z" />
    <path d="M14 8H8" />
    <path d="M16 12H8" />
    <path d="M13 16H8" />
  </svg>
);

interface VehicleCardProps {
  vehicle: Vehicle;
  onEdit: (vehicle: Vehicle) => void;
}

const VehicleCard: React.FC<VehicleCardProps> = ({ vehicle, onEdit }) => {
  const { t } = useTranslation();
  const { syncVehicleToFund, isVehicleSynced } = useGarage();

  const totalAnnual = calculateVehicleAnnualCost(vehicle);
  const monthly = calculateVehicleMonthlyCost(vehicle);
  const isSynced = isVehicleSynced(vehicle.id);

  return (
    <ConfigurationCard
      className="cursor-pointer hover:border-purple-500/50 transition-colors"
      icon={<Car className="text-purple-500" size={24} />}
      title={vehicle.name}
      subtitle={`${formatCurrency(totalAnnual, i18n.language)} / anno`}
      topRightValue={`${formatCurrency(monthly, i18n.language)}`}
      topRightLabel={t("garage.monthly_impact")}
      topRightValueClassName="text-emerald-900 dark:text-emerald-400"
    >
      <div className="pt-2" onClick={() => onEdit(vehicle)}>
        <div className="grid grid-cols-2 gap-4 text-sm mb-6">
          <div className="flex items-center gap-3 text-slate-600 dark:text-slate-300">
            <ShieldCheck size={16} className="text-blue-500" />
            <span>{t("garage.costs.insurance")}</span>
            <span className="ml-auto font-mono font-bold">
              {vehicle.costs.insurance}€
            </span>
          </div>
          <div className="flex items-center gap-3 text-slate-600 dark:text-slate-300">
            <ReceiptEuro size={16} className="text-amber-500" />
            <span>{t("garage.costs.tax")}</span>
            <span className="ml-auto font-mono font-bold">
              {vehicle.costs.tax}€
            </span>
          </div>
          <div className="flex items-center gap-3 text-slate-600 dark:text-slate-300">
            <RefreshCw size={16} className="text-green-500" />
            <span>{t("garage.costs.inspection")}</span>
            <span className="ml-auto font-mono font-bold">
              {vehicle.costs.inspection}€
            </span>
          </div>
          <div className="flex items-center gap-3 text-slate-600 dark:text-slate-300">
            <Wrench size={16} className="text-orange-500" />
            <span>{t("garage.costs.maintenance")}</span>
            <span className="ml-auto font-mono font-bold">
              {vehicle.costs.maintenance}€
            </span>
          </div>
        </div>

        <button
          onClick={(e) => {
            e.stopPropagation();
            syncVehicleToFund(vehicle);
            alert(t("garage.sync_completed"));
          }}
          className={`w-full py-3 rounded-xl font-bold text-sm flex items-center justify-center gap-2 transition-all ${
            isSynced
              ? "bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 border border-emerald-300 dark:border-emerald-700"
              : "bg-slate-100 dark:bg-slate-800 border border-dashed border-slate-300 dark:border-slate-700 hover:border-purple-500 text-slate-600 dark:text-slate-300"
          }`}
        >
          {isSynced ? (
            <>
              <Check size={16} /> {t("garage.sync_done")}
            </>
          ) : (
            <>
              <RefreshCw size={16} /> {t("garage.sync_fund")}
            </>
          )}
        </button>
      </div>
    </ConfigurationCard>
  );
};

export default VehicleCard;
