"use client";

import React, { useEffect } from "react";
import { useTranslation } from "react-i18next";
import { Car } from "lucide-react";
import { useGarage } from "../../application/useGarage";
import { formatCurrency } from "../../../../shared/utils";
import { usePrivacy } from "@context/PrivacyContext";
import WidgetCard from "../../../../components/modules/dashboard/WidgetCard";
import { useFeatureValidation } from "../../../../core/validation/useFeatureValidation";

const GarageWidget = () => {
  const { vehicles, getTotalGarageValue, getTotalMaintenanceCost } =
    useGarage();
  const { t, i18n } = useTranslation();
  const { isPrivacyMode } = usePrivacy();
  const { setValidationResult } = useFeatureValidation("garage");

  // Local state
  const totalValue = getTotalGarageValue();
  const maintenanceCost = getTotalMaintenanceCost();

  useEffect(() => {
    // Basic validation
    setValidationResult({
      isValid: true,
      issues: [],
    });
  }, [setValidationResult]);

  return (
    <WidgetCard
      title={t("sidebar.garage_vault", "Garage")}
      subtitle={`${vehicles.length} ${t(
        "dashboard.active_vehicles",
        "veicoli attivi"
      )}`}
      icon={<Car size={20} />}
      iconClassName="bg-indigo-100 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400"
      glowColor="purple"
      detailsLink="/garage"
      metric={formatCurrency(
        maintenanceCost,
        i18n.language,
        "EUR",
        isPrivacyMode
      )}
      metricLabel={t("dashboard.monthly_impact", "Impatto Mensile")}
    >
      <div className="flex-1 flex flex-col justify-center space-y-4 pt-2">
        {/* Total Value */}
        <div className="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 flex justify-between items-center">
          <span className="text-xs font-bold text-slate-500 uppercase">
            {t("garage.total_value", "Valore Garage")}
          </span>
          <span className="font-bold text-slate-700 dark:text-slate-300">
            {formatCurrency(totalValue, i18n.language, "EUR", isPrivacyMode)}
          </span>
        </div>
      </div>
    </WidgetCard>
  );
};

export default GarageWidget;
