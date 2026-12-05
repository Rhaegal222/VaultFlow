"use client";

import React, { useState } from "react";
import { useTranslation } from "react-i18next";
import { Car, Plus } from "lucide-react";
import Card from "@/core/ui/Card";
import { FeatureHeader, Button } from "@/core/ui";
import VehicleCard from "./VehicleCard";
import VehicleModal from "./VehicleModal"; // Ensure this is moved/exported
import { useGarage } from "../../application/useGarage";
import { Vehicle } from "../../domain/types";

const GarageList = () => {
  const { vehicles, saveVehicle, deleteVehicle } = useGarage();
  const { t } = useTranslation();

  const [showModal, setShowModal] = useState(false);
  const [selectedVehicle, setSelectedVehicle] = useState<Vehicle | null>(null);

  const handleOpenAddModal = () => {
    setSelectedVehicle(null);
    setShowModal(true);
  };

  const handleOpenEditModal = (vehicle: Vehicle) => {
    setSelectedVehicle(vehicle);
    setShowModal(true);
  };

  const handleCloseModal = () => {
    setShowModal(false);
    setSelectedVehicle(null);
  };

  const handleSaveVehicle = (vehicle: Vehicle) => {
    saveVehicle(vehicle);
    handleCloseModal();
  };

  return (
    <div className="space-y-6 animate-in fade-in duration-500 pb-20">
      {/* Header */}
      <FeatureHeader
        icon={<Car size={24} />}
        title={t("garage.title")}
        subtitle={t("garage.subtitle")}
        color="purple"
        actions={
          <Button
            onClick={handleOpenAddModal}
            icon={<Plus size={16} />}
            color="blue"
          >
            {t("garage.add_vehicle")}
          </Button>
        }
      />

      {/* Vehicles Grid */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {vehicles.map((vehicle) => (
          <VehicleCard
            key={vehicle.id}
            vehicle={vehicle}
            onEdit={handleOpenEditModal}
          />
        ))}
      </div>

      {/* Empty State */}
      {vehicles.length === 0 && (
        <Card className="text-center py-12 border-dashed">
          <Car
            className="mx-auto mb-4 text-slate-300 dark:text-slate-700"
            size={48}
          />
          <p className="text-slate-400">{t("garage.no_vehicles")}</p>
          <button
            onClick={handleOpenAddModal}
            className="mt-4 text-purple-500 font-bold text-sm hover:text-purple-400"
          >
            + {t("garage.add_vehicle")}
          </button>
        </Card>
      )}

      {/* Vehicle Modal */}
      <VehicleModal
        isOpen={showModal}
        vehicle={selectedVehicle}
        onClose={handleCloseModal}
        onSave={handleSaveVehicle}
        onDelete={deleteVehicle}
      />
    </div>
  );
};

export default GarageList;
