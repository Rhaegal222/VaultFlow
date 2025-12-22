import React, { useState, useEffect } from "react";
import { X, CheckCircle2, Trash2, Car } from "lucide-react";
import { useTranslation } from "react-i18next";
import { ConfigurationCard } from "../ui/ConfigurationCard";
import { Vehicle, Frequency } from "../../types";
import {
  formatCurrency,
  normalizeToMonthly,
} from "../../services/financeService";

interface VehicleModalProps {
  isOpen: boolean;
  vehicle: Vehicle | null;
  onClose: () => void;
  onSave: (vehicle: Vehicle) => void;
  onDelete?: (vehicleId: string) => void;
}

const FREQUENCY_OPTIONS: {
  value: Frequency;
  label: string;
  labelEn: string;
}[] = [
  { value: "MONTHLY", label: "Mensile", labelEn: "Monthly" },
  { value: "BIANNUAL", label: "Semestrale", labelEn: "Semi-annual" },
  { value: "ANNUAL", label: "Annuale", labelEn: "Annual" },
];

const VehicleModal: React.FC<VehicleModalProps> = ({
  isOpen,
  vehicle,
  onClose,
  onSave,
  onDelete,
}) => {
  const { t, i18n } = useTranslation();
  const isEditing = !!vehicle;

  const [name, setName] = useState("");
  const [tax, setTax] = useState<number>(0);
  const [insurance, setInsurance] = useState<number>(0);
  const [insuranceFreq, setInsuranceFreq] = useState<Frequency>("ANNUAL");
  const [inspection, setInspection] = useState<number>(0);
  const [maintenance, setMaintenance] = useState<number>(0);
  const [maintenanceFreq, setMaintenanceFreq] = useState<Frequency>("ANNUAL");

  useEffect(() => {
    if (isOpen) {
      if (vehicle) {
        setName(vehicle.name);
        setTax(vehicle.costs.tax);
        setInsurance(vehicle.costs.insurance);
        setInsuranceFreq(vehicle.costs.insuranceFreq || "ANNUAL");
        setInspection(vehicle.costs.inspection);
        setMaintenance(vehicle.costs.maintenance);
        setMaintenanceFreq(vehicle.costs.maintenanceFreq || "ANNUAL");
      } else {
        setName("");
        setTax(0);
        setInsurance(0);
        setInsuranceFreq("ANNUAL");
        setInspection(0);
        setMaintenance(0);
        setMaintenanceFreq("ANNUAL");
      }
    }
  }, [isOpen, vehicle]);

  if (!isOpen) return null;

  // Calculate monthly allocations
  const insuranceMonthly = normalizeToMonthly(insurance, insuranceFreq);
  const taxMonthly = normalizeToMonthly(tax, "ANNUAL"); // Tax is always annual
  const inspectionMonthly = normalizeToMonthly(inspection, "BIENNIAL"); // Inspection every 2 years
  const maintenanceMonthly = normalizeToMonthly(maintenance, maintenanceFreq);

  const totalMonthly =
    Math.round(
      (insuranceMonthly + taxMonthly + inspectionMonthly + maintenanceMonthly) *
        100
    ) / 100;
  const totalAnnual = Math.round(totalMonthly * 12 * 100) / 100;

  const handleSave = () => {
    if (!name.trim()) return;

    const savedVehicle: Vehicle = {
      id: vehicle?.id || crypto.randomUUID(),
      name: name.trim(),
      costs: {
        tax,
        insurance,
        insuranceFreq,
        inspection,
        maintenance,
        maintenanceFreq,
      },
    };

    onSave(savedVehicle);
    onClose();
  };

  const handleDelete = () => {
    if (vehicle && onDelete && confirm(t("vehicleModal.confirm_delete"))) {
      onDelete(vehicle.id);
      onClose();
    }
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
      <div className="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl w-full max-w-lg shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
        {/* Header */}
        <div className="bg-slate-50 dark:bg-slate-950 p-5 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center shrink-0">
          <div className="flex items-center gap-3">
            <div className="p-2 bg-purple-500/10 rounded-lg">
              <Car className="text-purple-500" size={20} />
            </div>
            <div>
              <h2 className="text-lg font-bold text-slate-900 dark:text-white">
                {isEditing
                  ? t("vehicleModal.edit_title")
                  : t("vehicleModal.add_title")}
              </h2>
              <p className="text-xs text-slate-500">
                {t("vehicleModal.subtitle")}
              </p>
            </div>
          </div>
          <button
            onClick={onClose}
            className="text-slate-500 hover:text-slate-900 dark:hover:text-white transition-colors text-2xl"
          >
            &times;
          </button>
        </div>

        {/* Body */}
        <div className="p-5 overflow-y-auto custom-scrollbar flex-1 space-y-4">
          {/* Vehicle Name */}
          <div className="bg-slate-50 dark:bg-slate-950 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
            <label className="text-[10px] uppercase font-bold text-slate-400 mb-2 block">
              {t("vehicleModal.name")}
            </label>
            <input
              type="text"
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder={t("vehicleModal.name_placeholder")}
              className="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-4 py-3 text-slate-900 dark:text-white focus:border-purple-500 outline-none font-medium"
            />
          </div>

          {/* Costs Section */}
          <div className="space-y-3">
            {/* Bollo (Tax) - Always Annual */}
            <div className="bg-slate-50 dark:bg-slate-950 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
              <div className="flex justify-between items-center mb-2">
                <label className="text-sm font-bold text-slate-600 dark:text-slate-300">
                  {t("garage.costs.tax")}
                </label>
                <span className="text-[10px] bg-amber-100 dark:bg-amber-900/30 text-amber-600 px-2 py-0.5 rounded font-medium">
                  {t("vehicleModal.annual")}
                </span>
              </div>
              <div className="relative">
                <span className="absolute left-3 top-2.5 text-slate-400">
                  €
                </span>
                <input
                  type="number"
                  min="0"
                  value={tax || ""}
                  onChange={(e) => setTax(Number(e.target.value))}
                  placeholder="0"
                  className="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg pl-8 pr-4 py-2 font-mono text-right focus:border-purple-500 outline-none"
                />
              </div>
            </div>

            {/* Insurance with Frequency */}
            <div className="bg-slate-50 dark:bg-slate-950 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
              <label className="text-sm font-bold text-slate-600 dark:text-slate-300 mb-2 block">
                {t("garage.costs.insurance")}
              </label>
              <div className="grid grid-cols-2 gap-3">
                <div className="relative">
                  <span className="absolute left-3 top-2.5 text-slate-400">
                    €
                  </span>
                  <input
                    type="number"
                    min="0"
                    value={insurance || ""}
                    onChange={(e) => setInsurance(Number(e.target.value))}
                    placeholder="0"
                    className="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg pl-8 pr-4 py-2 font-mono text-right focus:border-purple-500 outline-none"
                  />
                </div>
                <select
                  value={insuranceFreq}
                  onChange={(e) =>
                    setInsuranceFreq(e.target.value as Frequency)
                  }
                  className="bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-sm focus:border-purple-500 outline-none"
                >
                  {FREQUENCY_OPTIONS.map((opt) => (
                    <option key={opt.value} value={opt.value}>
                      {i18n.language === "en" ? opt.labelEn : opt.label}
                    </option>
                  ))}
                </select>
              </div>
              {insurance > 0 && insuranceFreq !== "MONTHLY" && (
                <p className="text-xs text-slate-400 text-right mt-1">
                  ={" "}
                  <span className="font-mono text-purple-500">
                    {formatCurrency(insuranceMonthly, i18n.language)}
                  </span>
                  /mese
                </p>
              )}
              {insurance > 0 && insuranceFreq === "MONTHLY" && (
                <p className="text-xs text-slate-400 text-right mt-1">
                  ={" "}
                  <span className="font-mono text-purple-500">
                    {formatCurrency(insurance * 12, i18n.language)}
                  </span>
                  /anno
                </p>
              )}
            </div>

            {/* Inspection - Always Biennial */}
            <div className="bg-slate-50 dark:bg-slate-950 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
              <div className="flex justify-between items-center mb-2">
                <label className="text-sm font-bold text-slate-600 dark:text-slate-300">
                  {t("garage.costs.inspection")}
                </label>
                <span className="text-[10px] bg-blue-100 dark:bg-blue-900/30 text-blue-600 px-2 py-0.5 rounded font-medium">
                  {t("vehicleModal.biennial")}
                </span>
              </div>
              <div className="relative">
                <span className="absolute left-3 top-2.5 text-slate-400">
                  €
                </span>
                <input
                  type="number"
                  min="0"
                  value={inspection || ""}
                  onChange={(e) => setInspection(Number(e.target.value))}
                  placeholder="0"
                  className="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg pl-8 pr-4 py-2 font-mono text-right focus:border-purple-500 outline-none"
                />
              </div>
            </div>

            {/* Maintenance with Frequency */}
            <div className="bg-slate-50 dark:bg-slate-950 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
              <label className="text-sm font-bold text-slate-600 dark:text-slate-300 mb-2 block">
                {t("garage.costs.maintenance")}
              </label>
              <div className="grid grid-cols-2 gap-3">
                <div className="relative">
                  <span className="absolute left-3 top-2.5 text-slate-400">
                    €
                  </span>
                  <input
                    type="number"
                    min="0"
                    value={maintenance || ""}
                    onChange={(e) => setMaintenance(Number(e.target.value))}
                    placeholder="0"
                    className="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg pl-8 pr-4 py-2 font-mono text-right focus:border-purple-500 outline-none"
                  />
                </div>
                <select
                  value={maintenanceFreq}
                  onChange={(e) =>
                    setMaintenanceFreq(e.target.value as Frequency)
                  }
                  className="bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-lg px-3 py-2 text-sm focus:border-purple-500 outline-none"
                >
                  {FREQUENCY_OPTIONS.map((opt) => (
                    <option key={opt.value} value={opt.value}>
                      {i18n.language === "en" ? opt.labelEn : opt.label}
                    </option>
                  ))}
                </select>
              </div>
              {maintenance > 0 && maintenanceFreq !== "MONTHLY" && (
                <p className="text-xs text-slate-400 text-right mt-1">
                  ={" "}
                  <span className="font-mono text-purple-500">
                    {formatCurrency(maintenanceMonthly, i18n.language)}
                  </span>
                  /mese
                </p>
              )}
              {maintenance > 0 && maintenanceFreq === "MONTHLY" && (
                <p className="text-xs text-slate-400 text-right mt-1">
                  ={" "}
                  <span className="font-mono text-purple-500">
                    {formatCurrency(maintenance * 12, i18n.language)}
                  </span>
                  /anno
                </p>
              )}
            </div>
          </div>
        </div>

        {/* Summary & Footer */}
        <div className="p-5 border-t border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950 shrink-0">
          {/* Summary */}
          <div className="flex justify-between items-center mb-4 p-3 bg-purple-50 dark:bg-purple-900/20 rounded-lg border border-purple-200 dark:border-purple-800">
            <div>
              <p className="text-[10px] uppercase font-bold text-purple-600 dark:text-purple-400">
                {t("vehicleModal.annual_cost")}
              </p>
              <p className="font-mono font-bold text-lg text-purple-700 dark:text-purple-300">
                {formatCurrency(totalAnnual, i18n.language)}
              </p>
            </div>
            <div className="text-right">
              <p className="text-[10px] uppercase font-bold text-purple-600 dark:text-purple-400">
                {t("vehicleModal.monthly_impact")}
              </p>
              <p className="font-mono font-bold text-lg text-purple-700 dark:text-purple-300">
                {formatCurrency(totalMonthly, i18n.language)}
              </p>
            </div>
          </div>

          {/* Actions */}
          <div className="flex gap-3">
            {isEditing && onDelete && (
              <button
                onClick={handleDelete}
                className="p-3 bg-rose-100 dark:bg-rose-900/30 text-rose-600 rounded-xl hover:bg-rose-200 dark:hover:bg-rose-900/50 transition-colors"
                title={t("common.delete")}
              >
                <Trash2 size={18} />
              </button>
            )}
            <button
              onClick={onClose}
              className="flex-1 py-3 bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-300 rounded-xl font-bold text-sm hover:bg-slate-300 dark:hover:bg-slate-700 transition-colors"
            >
              {t("common.cancel")}
            </button>
            <button
              onClick={handleSave}
              disabled={!name.trim()}
              className="flex-1 py-3 bg-purple-600 hover:bg-purple-500 text-white rounded-xl font-bold text-sm shadow-lg shadow-purple-500/20 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
            >
              {isEditing ? t("vehicleModal.save") : t("vehicleModal.add")}
            </button>
          </div>
        </div>
      </div>
    </div>
  );
};

export default VehicleModal;
