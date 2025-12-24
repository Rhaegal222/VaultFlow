import React from "react";
import { useTranslation } from "react-i18next";
import { Car, Wallet, ArrowRight } from "lucide-react";
import { useGarage } from "../../application/useGarage";
import { formatCurrency } from "../../../../shared/utils";
import Card from "../../../../components/ui/Card";
import { Link } from "react-router-dom";

const GarageWidget = () => {
  const { vehicles, calculateVehicleMonthlyCost } = useGarage();
  const { t, i18n } = useTranslation();

  // Compute Stats
  const totalVehicles = vehicles.length;
  // Calculate total monthly impact of all vehicles
  const totalMonthlyImpact = vehicles.reduce(
    (sum, v) => sum + calculateVehicleMonthlyCost(v),
    0
  );

  return (
    <Card className="h-full flex flex-col">
      <div className="flex justify-between items-center mb-6">
        <div className="flex items-center gap-3">
          <div className="p-2 bg-purple-100 dark:bg-purple-900/30 rounded-lg text-purple-600 dark:text-purple-400">
            <Car size={20} />
          </div>
          <div>
            <h3 className="font-bold text-slate-800 dark:text-white">
              {t("nav.garage", "Garage")}
            </h3>
            <p className="text-xs text-slate-500">
              {totalVehicles} {t("dashboard.active_vehicles", "veicoli attivi")}
            </p>
          </div>
        </div>
        <Link
          to="/garage"
          className="text-xs font-bold text-emerald-500 hover:text-emerald-400 flex items-center gap-1"
        >
          {t("common.details", "Dettagli")} <ArrowRight size={14} />
        </Link>
      </div>

      <div className="flex-1 flex flex-col justify-center">
        <div className="border border-slate-100 dark:border-slate-800 rounded-xl p-4 bg-slate-50 dark:bg-slate-900/30">
          <div className="flex items-center gap-3 mb-2">
            <Wallet size={16} className="text-purple-500" />
            <span className="text-xs font-bold uppercase text-slate-500">
              {t("garage.monthly_impact", "Impatto Mensile")}
            </span>
          </div>
          <p className="text-2xl font-bold text-slate-800 dark:text-white">
            {formatCurrency(totalMonthlyImpact, i18n.language)}
          </p>
        </div>
      </div>
    </Card>
  );
};

export default GarageWidget;
