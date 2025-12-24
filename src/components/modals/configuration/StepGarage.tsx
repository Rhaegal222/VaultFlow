import React, { useState } from "react";
import { Car, Plus, Trash2, ChevronDown, ChevronRight } from "lucide-react";
import { UserProfile, Vehicle, Frequency } from "../../../types";
import {
  Button,
  InputCurrency,
  InfoBox,
  Select,
  EmptyState,
} from "../../../core/ui";
import { useTranslation } from "react-i18next";
import {
  formatCurrency,
  normalizeToMonthly,
} from "../../../services/financeService";

interface StepGarageProps {
  profile: UserProfile;
  onUpdateProfile: (profile: UserProfile) => void;
}

export const StepGarage: React.FC<StepGarageProps> = ({
  profile,
  onUpdateProfile,
}) => {
  const { t, i18n } = useTranslation();
  const [expandedVehicleId, setExpandedVehicleId] = useState<string | null>(
    null
  );

  const addVehicle = () => {
    const newVehicle: Vehicle = {
      id: crypto.randomUUID(),
      name: t("garage.new_vehicle"),
      costs: {
        tax: 0,
        insurance: 0,
        inspection: 0,
        maintenance: 0,
      },
    };
    onUpdateProfile({
      ...profile,
      vehicles: [...(profile.vehicles || []), newVehicle],
    });
    setExpandedVehicleId(newVehicle.id);
  };

  const removeVehicle = (id: string) => {
    onUpdateProfile({
      ...profile,
      vehicles: (profile.vehicles || []).filter((v) => v.id !== id),
    });
  };

  const updateVehicle = (id: string, updates: Partial<Vehicle>) => {
    onUpdateProfile({
      ...profile,
      vehicles: (profile.vehicles || []).map((v) =>
        v.id === id ? { ...v, ...updates } : v
      ),
    });
  };

  const updateVehicleCost = (
    id: string,
    costKey: keyof Vehicle["costs"],
    value: number | Frequency
  ) => {
    onUpdateProfile({
      ...profile,
      vehicles: (profile.vehicles || []).map((v) => {
        if (v.id === id) {
          return {
            ...v,
            costs: { ...v.costs, [costKey]: value },
          };
        }
        return v;
      }),
    });
  };

  return (
    <div className="space-y-6 animate-in slide-in-from-right-4 fade-in duration-300">
      <div className="flex justify-end">
        <Button
          onClick={addVehicle}
          size="sm"
          className="bg-emerald-600 hover:bg-emerald-500 text-white shadow-md shadow-emerald-900/10"
          icon={<Plus size={14} />}
        >
          {t("config.garage.add_vehicle")}
        </Button>
      </div>

      <InfoBox>{t("config.garage.info")}</InfoBox>

      {(!profile.vehicles || profile.vehicles.length === 0) && (
        <div className="text-center py-10 text-slate-400 italic bg-white dark:bg-slate-900 rounded-xl border border-dashed border-slate-300 dark:border-slate-800 shadow-inner">
          {t("garage.no_vehicles")}
        </div>
      )}

      <div className="space-y-4">
        {profile.vehicles?.map((vehicle) => {
          const taxMonthly = normalizeToMonthly(
            vehicle.costs.tax || 0,
            "ANNUAL"
          );
          const insuranceMonthly = normalizeToMonthly(
            vehicle.costs.insurance || 0,
            vehicle.costs.insuranceFreq || "ANNUAL"
          );
          const inspectionMonthly = normalizeToMonthly(
            vehicle.costs.inspection || 0,
            "BIENNIAL"
          );
          const maintenanceMonthly = normalizeToMonthly(
            vehicle.costs.maintenance || 0,
            vehicle.costs.maintenanceFreq || "ANNUAL"
          );

          const monthlyImpact =
            taxMonthly +
            insuranceMonthly +
            inspectionMonthly +
            maintenanceMonthly;
          const isExpanded = expandedVehicleId === vehicle.id;

          return (
            <div
              key={vehicle.id}
              className={`rounded-xl border transition-all duration-300 overflow-hidden ${
                isExpanded
                  ? "bg-slate-50 dark:bg-slate-950/50 border-emerald-500/30 ring-1 ring-emerald-500/30 shadow-md"
                  : "bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 hover:border-slate-300 dark:hover:border-slate-700 shadow-sm"
              }`}
            >
              {/* Card Header */}
              <div
                className="p-4 flex items-center gap-3 cursor-pointer select-none"
                onClick={() =>
                  setExpandedVehicleId(isExpanded ? null : vehicle.id)
                }
              >
                <div className="text-slate-400 p-1">
                  {isExpanded ? (
                    <ChevronDown size={18} />
                  ) : (
                    <ChevronRight size={18} />
                  )}
                </div>
                <div className="flex-1">
                  <input
                    value={vehicle.name}
                    onClick={(e) => e.stopPropagation()}
                    onChange={(e) =>
                      updateVehicle(vehicle.id, { name: e.target.value })
                    }
                    className="bg-transparent font-bold text-slate-800 dark:text-white outline-none placeholder-slate-500 w-full text-base"
                    placeholder={t("garage.vehicle_name_placeholder")}
                  />
                </div>
                <div className="text-right px-4 border-r border-slate-200 dark:border-slate-800 hidden sm:block">
                  <p className="text-[10px] text-slate-400 uppercase font-bold tracking-wider">
                    {t("garage.monthly_impact")}
                  </p>
                  <p className="text-emerald-600 dark:text-emerald-400 font-mono font-bold text-sm">
                    {formatCurrency(monthlyImpact, i18n.language)}
                  </p>
                </div>
                <Button
                  onClick={(e) => {
                    e.stopPropagation();
                    removeVehicle(vehicle.id);
                  }}
                  variant="ghost"
                  icon={<Trash2 size={16} />}
                  className="text-slate-300 hover:text-rose-500 transition-colors p-2 h-auto w-auto"
                  title={t("common.delete")}
                />
              </div>

              {/* Card Body (Expandable) */}
              {isExpanded && (
                <div className="px-6 pb-6 pt-4 border-t border-slate-200 dark:border-slate-800 animate-in fade-in slide-in-from-top-2 duration-200">
                  <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <InputCurrency
                      label={t("garage.costs.tax")}
                      value={vehicle.costs.tax}
                      onChange={(v) => updateVehicleCost(vehicle.id, "tax", v)}
                    />

                    {/* Insurance Row */}
                    <div className="flex flex-col gap-1">
                      <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 block">
                        {t("garage.costs.insurance")}
                      </label>
                      <div className="flex gap-2 items-center">
                        <div className="w-[60%]">
                          <InputCurrency
                            value={vehicle.costs.insurance}
                            onChange={(v) =>
                              updateVehicleCost(vehicle.id, "insurance", v)
                            }
                            size="sm"
                          />
                        </div>
                        <div className="flex-1">
                          <Select
                            value={vehicle.costs.insuranceFreq || "ANNUAL"}
                            onChange={(e) =>
                              updateVehicleCost(
                                vehicle.id,
                                "insuranceFreq",
                                e.target.value as Frequency
                              )
                            }
                            options={[
                              {
                                value: "MONTHLY",
                                label: t("frequency.monthly"),
                              },
                              {
                                value: "QUARTERLY",
                                label: t("frequency.quarterly"),
                              },
                              {
                                value: "BIANNUAL",
                                label: t("frequency.biannual"),
                              },
                              { value: "ANNUAL", label: t("frequency.annual") },
                            ]}
                            size="sm"
                          />
                        </div>
                      </div>
                    </div>

                    <InputCurrency
                      label={t("garage.costs.inspection")}
                      value={vehicle.costs.inspection}
                      onChange={(v) =>
                        updateVehicleCost(vehicle.id, "inspection", v)
                      }
                    />

                    {/* Maintenance Row */}
                    <div className="flex flex-col gap-1">
                      <label className="text-[10px] uppercase font-bold text-slate-400 mb-1 block">
                        {t("garage.costs.maintenance")}
                      </label>
                      <div className="flex gap-2 items-center">
                        <div className="w-[60%]">
                          <InputCurrency
                            value={vehicle.costs.maintenance}
                            onChange={(v) =>
                              updateVehicleCost(vehicle.id, "maintenance", v)
                            }
                            size="sm"
                          />
                        </div>
                        <div className="flex-1">
                          <Select
                            value={vehicle.costs.maintenanceFreq || "ANNUAL"}
                            onChange={(e) =>
                              updateVehicleCost(
                                vehicle.id,
                                "maintenanceFreq",
                                e.target.value as Frequency
                              )
                            }
                            options={[
                              {
                                value: "MONTHLY",
                                label: t("frequency.monthly"),
                              },
                              { value: "ANNUAL", label: t("frequency.annual") },
                            ]}
                            size="sm"
                          />
                        </div>
                      </div>
                    </div>
                  </div>

                  {/* Summary Totals in Mobile or bottom for clarity */}
                  <div className="mt-6 pt-4 border-t border-dashed border-slate-200 dark:border-slate-800 flex justify-between items-center sm:hidden">
                    <div>
                      <p className="text-[10px] uppercase font-bold text-slate-400">
                        {t("garage.total_annual")}
                      </p>
                      <p className="text-base font-bold text-slate-700 dark:text-slate-300 font-mono">
                        {formatCurrency(monthlyImpact * 12, i18n.language)}
                      </p>
                    </div>
                    <div className="text-right">
                      <p className="text-[10px] uppercase font-bold text-emerald-500">
                        {t("garage.monthly_impact")}
                      </p>
                      <p className="text-lg font-bold text-emerald-600 dark:text-emerald-400 font-mono">
                        {formatCurrency(monthlyImpact, i18n.language)}
                      </p>
                    </div>
                  </div>
                </div>
              )}
            </div>
          );
        })}
      </div>
    </div>
  );
};
