"use client";

import { useFinance } from "@context/FinanceContext";
import { useTranslation } from "react-i18next";
import { Vehicle } from "../domain/types";
import {
  calculateVehicleAnnualCost,
  calculateVehicleMonthlyCost,
  generateVehicleFundItems,
} from "../domain/logic";

export const useGarage = () => {
  // 1. ACCESS
  const { configuration, updateConfiguration, updateFinancials, financials } =
    useFinance();
  const { t } = useTranslation();

  // 2. SELECT
  const vehicles = configuration.profile.vehicles || [];
  const sinkingFunds = configuration.sinkingFunds || [];

  // 3. COMPUTE
  const isVehicleSynced = (vehicleId: string) => {
    return sinkingFunds.some((f) => f.linkedVehicleId === vehicleId);
  };

  // 4. ACTIONS
  const saveVehicle = (vehicle: Vehicle) => {
    const existingIndex = vehicles.findIndex((v) => v.id === vehicle.id);
    let updatedVehicles: Vehicle[];

    if (existingIndex >= 0) {
      updatedVehicles = vehicles.map((v) =>
        v.id === vehicle.id ? vehicle : v
      );
    } else {
      updatedVehicles = [...vehicles, vehicle];
    }

    updateConfiguration({
      profile: {
        ...configuration.profile,
        vehicles: updatedVehicles,
      },
    });
  };

  const deleteVehicle = (vehicleId: string) => {
    // Remove vehicle
    const updatedVehicles = vehicles.filter((v) => v.id !== vehicleId);

    // Also remove linked fund if exists
    const updatedFunds = sinkingFunds.filter(
      (f) => f.linkedVehicleId !== vehicleId
    );

    // Get fund ID to remove balance?
    // Legacy logic removed fund balance implicitly by removing fund from config?
    // Let's explicitly clean up fund balance if we can
    const removedFunds = sinkingFunds.filter(
      (f) => f.linkedVehicleId === vehicleId
    );
    const updatedFundBalances = { ...financials.fundBalances };
    removedFunds.forEach((f) => {
      delete updatedFundBalances[f.id];
    });

    updateConfiguration({
      profile: {
        ...configuration.profile,
        vehicles: updatedVehicles,
      },
      sinkingFunds: updatedFunds,
    });

    if (removedFunds.length > 0) {
      updateFinancials({ fundBalances: updatedFundBalances });
    }
  };

  const syncVehicleToFund = (vehicle: Vehicle) => {
    const existingFund = sinkingFunds.find(
      (f) => f.linkedVehicleId === vehicle.id
    );

    const labels = {
      tax: t("garage.costs.tax"),
      insurance: t("garage.costs.insurance"),
      inspection: t("garage.costs.inspection"),
      maintenance: t("garage.costs.maintenance"),
    };

    const items = generateVehicleFundItems(vehicle, labels);

    // Calculate target as annual cost
    const totalMonthly = items.reduce(
      (sum, item) => sum + item.monthlyAllocation,
      0
    );
    const targetAmount = Math.round(totalMonthly * 12 * 100) / 100;

    if (existingFund) {
      // Update existing
      const updatedFunds = sinkingFunds.map((f) => {
        if (f.id === existingFund.id) {
          return { ...f, items, targetAmount };
        }
        return f;
      });
      updateConfiguration({ sinkingFunds: updatedFunds });
    } else {
      // Create new
      const newFund = {
        id: crypto.randomUUID(),
        name: `Garage: ${vehicle.name}`,
        items,
        targetAmount,
        currentBalance: 0,
        linkedVehicleId: vehicle.id,
        // Optional: icon logic, etc.
      };

      updateConfiguration({
        sinkingFunds: [...sinkingFunds, newFund as any],
      });

      updateFinancials({
        fundBalances: { ...financials.fundBalances, [newFund.id]: 0 },
      });
    }
  };

  return {
    // Data
    vehicles,

    // Logic
    isVehicleSynced,
    calculateVehicleAnnualCost,
    calculateVehicleMonthlyCost,

    // Actions
    saveVehicle,
    deleteVehicle,
    syncVehicleToFund,

    // Getters
    getTotalGarageValue: () =>
      vehicles.reduce((sum, v) => sum + (v.value || 0), 0),
    getTotalMaintenanceCost: () =>
      vehicles.reduce((sum, v) => sum + calculateVehicleMonthlyCost(v), 0),
  };
};
