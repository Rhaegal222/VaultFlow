import { Frequency } from "../../../shared/types";
import { Vehicle } from "./types";
import { normalizeToMonthly } from "../../../shared/utils";

/**
 * Calculates total annual cost for a vehicle
 */
export const calculateVehicleAnnualCost = (vehicle: Vehicle): number => {
  const insuranceFreq = vehicle.costs.insuranceFreq || "ANNUAL";
  const maintenanceFreq = vehicle.costs.maintenanceFreq || "ANNUAL";

  const taxAnnual = vehicle.costs.tax;
  const insuranceAnnual =
    normalizeToMonthly(vehicle.costs.insurance, insuranceFreq) * 12;
  // Inspection is typically biennial
  const inspectionAnnual =
    normalizeToMonthly(vehicle.costs.inspection, "BIENNIAL") * 12;
  const maintenanceAnnual =
    normalizeToMonthly(vehicle.costs.maintenance, maintenanceFreq) * 12;

  return taxAnnual + insuranceAnnual + inspectionAnnual + maintenanceAnnual;
};

/**
 * Calculates monthly cost impact
 */
export const calculateVehicleMonthlyCost = (vehicle: Vehicle): number => {
  return calculateVehicleAnnualCost(vehicle) / 12;
};

/**
 * Generates Sinking Fund items structure for a vehicle
 */
export const generateVehicleFundItems = (
  vehicle: Vehicle,
  labels: {
    tax: string;
    insurance: string;
    inspection: string;
    maintenance: string;
  }
) => {
  const insuranceFreq = vehicle.costs.insuranceFreq || "ANNUAL";
  const maintenanceFreq = vehicle.costs.maintenanceFreq || "ANNUAL";

  return [
    {
      id: crypto.randomUUID(),
      label: labels.tax,
      nominalAmount: vehicle.costs.tax,
      frequency: "ANNUAL" as Frequency,
      monthlyAllocation:
        Math.round(normalizeToMonthly(vehicle.costs.tax, "ANNUAL") * 100) / 100,
      isEssential: true,
    },
    {
      id: crypto.randomUUID(),
      label: labels.insurance,
      nominalAmount: vehicle.costs.insurance,
      frequency: insuranceFreq,
      monthlyAllocation:
        Math.round(
          normalizeToMonthly(vehicle.costs.insurance, insuranceFreq) * 100
        ) / 100,
      isEssential: true,
    },
    {
      id: crypto.randomUUID(),
      label: labels.inspection,
      nominalAmount: vehicle.costs.inspection,
      frequency: "BIENNIAL" as Frequency,
      monthlyAllocation:
        Math.round(
          normalizeToMonthly(vehicle.costs.inspection, "BIENNIAL") * 100
        ) / 100,
      isEssential: true,
    },
    {
      id: crypto.randomUUID(),
      label: labels.maintenance,
      nominalAmount: vehicle.costs.maintenance,
      frequency: maintenanceFreq,
      monthlyAllocation:
        Math.round(
          normalizeToMonthly(vehicle.costs.maintenance, maintenanceFreq) * 100
        ) / 100,
      isEssential: false,
    },
  ];
};
